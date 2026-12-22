<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Services;

use App\Domain\Subscriptions\Enums\SubscriptionStatus;
use App\Domain\Subscriptions\Models\Plan;
use App\Domain\Subscriptions\Models\Subscription;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class SubscriptionService
{
    public function current(Center|Teacher $subscriber): ?Subscription
    {
        return Subscription::query()
            ->where('subscriber_type', $subscriber->getMorphClass())
            ->where('subscriber_id', $subscriber->getKey())
            ->whereIn('status', SubscriptionStatus::usable())
            ->with('plan')
            ->latest('starts_at')
            ->first();
    }

    public function hasAny(Center|Teacher $subscriber): bool
    {
        return Subscription::query()
            ->where('subscriber_type', $subscriber->getMorphClass())
            ->where('subscriber_id', $subscriber->getKey())
            ->exists();
    }

    /** @return array<string, mixed> */
    public function features(Center|Teacher $subscriber): array
    {
        return $this->current($subscriber)?->effectiveFeatures() ?? [];
    }

    public function hasFeature(Center|Teacher $subscriber, string $feature): bool
    {
        return (bool) ($this->features($subscriber)[$feature] ?? false);
    }

    /** Returns -1 for unlimited. */
    public function limit(Center|Teacher $subscriber, string $key): int
    {
        return (int) ($this->features($subscriber)[$key] ?? -1);
    }

    /**
     * Abort when adding $adding items would pass the plan limit.
     * Accounts that never had a subscription are not limited (legacy / manual setups).
     */
    public function assertWithinLimit(Center|Teacher|null $subscriber, string $key, int $currentCount, int $adding = 1): void
    {
        if ($subscriber === null || ! $this->hasAny($subscriber)) {
            return;
        }

        $current = $this->current($subscriber);
        if ($current === null) {
            throw new HttpException(402, 'Your subscription is not active.');
        }

        $limit = $this->limit($subscriber, $key);
        if ($limit >= 0 && $currentCount + $adding > $limit) {
            throw new HttpException(402, __('Plan limit reached for :key (:limit).', ['key' => $key, 'limit' => $limit]));
        }
    }

    /** @return array<string, mixed> */
    public function summary(Center|Teacher $subscriber): array
    {
        $current = $this->current($subscriber);

        return [
            'subscriber_type' => $subscriber->getMorphClass(),
            'subscriber_id' => $subscriber->getKey(),
            'subscription' => $current,
            'features' => $current?->effectiveFeatures() ?? [],
        ];
    }

    /**
     * Create a trial or active subscription directly (supervisor approval / manual grant).
     */
    public function grant(Center|Teacher $subscriber, Plan $plan, ?string $priceKey, ?int $trialDays, ?User $by = null, string $method = 'manual'): Subscription
    {
        $price = $priceKey !== null ? $plan->price($priceKey) : null;
        if ($priceKey !== null && $price === null) {
            throw ValidationException::withMessages(['price_key' => ['The selected price_key does not exist on this plan.']]);
        }

        $now = now();

        return DB::transaction(function () use ($subscriber, $plan, $price, $priceKey, $trialDays, $by, $method, $now): Subscription {
            $this->closeOthers($subscriber);

            if ($trialDays !== null && $trialDays > 0) {
                return Subscription::create([
                    'subscriber_type' => $subscriber->getMorphClass(),
                    'subscriber_id' => $subscriber->getKey(),
                    'plan_id' => $plan->id,
                    'price_key' => $priceKey,
                    'status' => SubscriptionStatus::Trialing,
                    'starts_at' => $now,
                    'trial_ends_at' => $now->copy()->addDays($trialDays),
                    'ends_at' => $now->copy()->addDays($trialDays),
                    'payment_method' => $method,
                    'activated_by' => $by?->id,
                ]);
            }

            return Subscription::create([
                'subscriber_type' => $subscriber->getMorphClass(),
                'subscriber_id' => $subscriber->getKey(),
                'plan_id' => $plan->id,
                'price_key' => $priceKey,
                'status' => SubscriptionStatus::Active,
                'starts_at' => $now,
                'ends_at' => $price ? $this->periodEnd($now, $price) : null,
                'amount_cents' => (int) ($price['price_cents'] ?? 0),
                'amount_paid_cents' => (int) ($price['price_cents'] ?? 0),
                'payment_method' => $method,
                'activated_by' => $by?->id,
            ]);
        });
    }

    /** Cash/manual checkout: creates a pending subscription that a supervisor activates. */
    public function checkout(Center|Teacher $subscriber, Plan $plan, string $priceKey, string $method = 'cash', ?string $notes = null): Subscription
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan_id' => ['This plan is not available.']]);
        }

        $price = $plan->price($priceKey);
        if ($price === null) {
            throw ValidationException::withMessages(['price_key' => ['The selected price_key does not exist on this plan.']]);
        }

        Subscription::query()
            ->where('subscriber_type', $subscriber->getMorphClass())
            ->where('subscriber_id', $subscriber->getKey())
            ->where('status', SubscriptionStatus::Pending)
            ->update(['status' => SubscriptionStatus::Cancelled]);

        return Subscription::create([
            'subscriber_type' => $subscriber->getMorphClass(),
            'subscriber_id' => $subscriber->getKey(),
            'plan_id' => $plan->id,
            'price_key' => $priceKey,
            'status' => SubscriptionStatus::Pending,
            'amount_cents' => (int) ($price['price_cents'] ?? 0),
            'payment_method' => $method,
            'notes' => $notes,
        ])->load('plan');
    }

    /** Supervisor confirms a pending (cash/manual) subscription, or renews an existing one. */
    public function activate(Subscription $subscription, User $by, ?int $amountPaidCents = null, ?string $notes = null): Subscription
    {
        if (! in_array($subscription->status, [SubscriptionStatus::Pending, SubscriptionStatus::PastDue, SubscriptionStatus::Suspended, SubscriptionStatus::Trialing], true)) {
            throw ValidationException::withMessages(['status' => ['This subscription cannot be activated.']]);
        }

        return DB::transaction(function () use ($subscription, $by, $amountPaidCents, $notes): Subscription {
            $subscriber = $subscription->subscriber;
            if (! $subscriber instanceof Center && ! $subscriber instanceof Teacher) {
                $subscriber = null;
            }
            $current = $subscriber ? $this->current($subscriber) : null;

            // Renewal starts when the running period ends (never in the past).
            $start = now();
            if ($current && $current->id !== $subscription->id && $current->status === SubscriptionStatus::Active && $current->ends_at?->isFuture()) {
                $start = $current->ends_at->copy();
            }

            $price = $subscription->plan?->price($subscription->price_key);
            if ($subscriber) {
                $this->closeOthers($subscriber, $subscription->id, keepActiveUntil: $start);
            }

            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'starts_at' => $start,
                'ends_at' => $price ? $this->periodEnd($start, $price) : null,
                'trial_ends_at' => null,
                'grace_ends_at' => null,
                'amount_paid_cents' => $amountPaidCents ?? $subscription->amount_cents,
                'activated_by' => $by->id,
                'notes' => $notes ?? $subscription->notes,
                'expiring_notified_at' => null,
            ]);

            return $subscription->fresh('plan');
        });
    }

    /**
     * Daily state machine: trialing/active → past_due (grace) → suspended.
     *
     * @return array{past_due: int, suspended: int}
     */
    public function sync(): array
    {
        $grace = (int) config('lms.subscription.grace_days', 7);
        $now = now();
        $pastDue = 0;
        $suspended = 0;

        Subscription::query()
            ->whereIn('status', [SubscriptionStatus::Trialing->value, SubscriptionStatus::Active->value])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now)
            ->each(function (Subscription $s) use ($grace, $now, &$pastDue): void {
                // A queued renewal takes over: just close this one.
                $renewal = Subscription::query()
                    ->where('subscriber_type', $s->subscriber_type)
                    ->where('subscriber_id', $s->subscriber_id)
                    ->where('status', SubscriptionStatus::Active)
                    ->where('id', '!=', $s->id)
                    ->where('starts_at', '<=', $now)
                    ->exists();

                if ($renewal) {
                    $s->update(['status' => SubscriptionStatus::Cancelled]);

                    return;
                }

                $s->update(['status' => SubscriptionStatus::PastDue, 'grace_ends_at' => $now->copy()->addDays($grace)]);
                $pastDue++;
            });

        Subscription::query()
            ->where('status', SubscriptionStatus::PastDue)
            ->where('grace_ends_at', '<=', $now)
            ->each(function (Subscription $s) use (&$suspended): void {
                $s->update(['status' => SubscriptionStatus::Suspended]);
                $suspended++;
            });

        return ['past_due' => $pastDue, 'suspended' => $suspended];
    }

    /** @param  array<string, mixed>  $price */
    private function periodEnd(CarbonInterface $start, array $price): CarbonInterface
    {
        return $start->copy()
            ->addMonthsNoOverflow((int) ($price['months'] ?? 0))
            ->addDays((int) ($price['days'] ?? 0));
    }

    private function closeOthers(Center|Teacher $subscriber, ?string $exceptId = null, ?CarbonInterface $keepActiveUntil = null): void
    {
        Subscription::query()
            ->where('subscriber_type', $subscriber->getMorphClass())
            ->where('subscriber_id', $subscriber->getKey())
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->whereIn('status', [SubscriptionStatus::Trialing->value, SubscriptionStatus::PastDue->value, SubscriptionStatus::Suspended->value, SubscriptionStatus::Pending->value, SubscriptionStatus::Active->value])
            ->get()
            ->each(function (Subscription $s) use ($keepActiveUntil): void {
                // Keep a running active period when the new one is queued after it.
                if ($keepActiveUntil && $s->status === SubscriptionStatus::Active && $keepActiveUntil->isFuture()) {
                    return;
                }
                $s->update(['status' => SubscriptionStatus::Cancelled]);
            });
    }
}
