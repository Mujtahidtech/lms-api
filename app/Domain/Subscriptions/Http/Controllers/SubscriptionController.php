<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Http\Controllers;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Subscriptions\Enums\SubscriptionStatus;
use App\Domain\Subscriptions\Models\Plan;
use App\Domain\Subscriptions\Models\Subscription;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Support\Access;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class SubscriptionController
{
    public function __construct(private readonly SubscriptionService $service) {}

    public function current(Request $request): JsonResponse
    {
        $subscriber = $this->ownSubscriber($request);

        return ApiResponse::success($this->service->summary($subscriber) + [
            'history' => Subscription::query()
                ->where('subscriber_type', $subscriber->getMorphClass())
                ->where('subscriber_id', $subscriber->getKey())
                ->with('plan')
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $subscriber = $this->ownSubscriber($request);
        $data = $request->validate([
            'plan_id' => ['required', 'string', Rule::exists('plans', 'id')->whereNull('deleted_at')],
            'price_key' => ['required', 'string'],
            'payment_method' => ['nullable', 'in:cash,manual'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $subscription = $this->service->checkout(
            $subscriber,
            Plan::query()->findOrFail($data['plan_id']),
            $data['price_key'],
            $data['payment_method'] ?? 'cash',
            $data['notes'] ?? null,
        );

        return ApiResponse::success([
            'subscription' => $subscription,
            'message' => 'Checkout recorded. Pay in cash and the supervisor will activate your subscription.',
        ], [], 201);
    }

    // ---- Supervisor ----

    public function adminIndex(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $page = Subscription::query()
            ->with(['plan', 'subscriber'])
            ->when(is_string($status) && $status !== '', fn ($q) => $q->where('status', $status))
            ->when($request->query('subscriber_id'), fn ($q, $id) => $q->where('subscriber_id', $id))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'subscriptions');
    }

    public function grant(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subscriber_type' => ['required', 'in:center,teacher'],
            'subscriber_id' => ['required', 'string'],
            'plan_id' => ['required', 'string', Rule::exists('plans', 'id')->whereNull('deleted_at')],
            'price_key' => ['nullable', 'string'],
            'trial_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $subscriber = Access::subscriberFor(
            $data['subscriber_type'] === 'center' ? $data['subscriber_id'] : null,
            $data['subscriber_type'] === 'teacher' ? $data['subscriber_id'] : null,
        );
        abort_if($subscriber === null, 404, 'Subscriber not found.');

        $subscription = $this->service->grant(
            $subscriber,
            Plan::query()->findOrFail($data['plan_id']),
            $data['price_key'] ?? null,
            $data['trial_days'] ?? null,
            $request->user(),
        );

        return ApiResponse::success(['subscription' => $subscription->load('plan')], [], 201);
    }

    public function activate(Request $request, Subscription $subscription): JsonResponse
    {
        $data = $request->validate([
            'amount_paid_cents' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return ApiResponse::success([
            'subscription' => $this->service->activate($subscription, $request->user(), $data['amount_paid_cents'] ?? null, $data['notes'] ?? null),
        ]);
    }

    public function cancel(Subscription $subscription): JsonResponse
    {
        $subscription->update(['status' => SubscriptionStatus::Cancelled]);

        return ApiResponse::success(['subscription' => $subscription->fresh('plan')]);
    }

    public function customFeatures(Request $request, Subscription $subscription): JsonResponse
    {
        $data = $request->validate([
            'custom_features' => ['present', 'nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $subscription->update([
            'custom_features' => $data['custom_features'] ?: null,
            'notes' => $data['notes'] ?? $subscription->notes,
        ]);

        $subscription->load('plan');

        return ApiResponse::success([
            'subscription' => $subscription,
            'effective_features' => $subscription->effectiveFeatures(),
        ]);
    }

    private function ownSubscriber(Request $request): Center|Teacher
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::Center, UserRole::Teacher], true), 403, 'Only centers and teachers have subscriptions.');
        abort_if($user->role === UserRole::Teacher && $user->teacher?->center_id !== null, 403, 'Center teachers use their center subscription.');

        $subscriber = Access::subscriber($user);
        abort_if($subscriber === null, 404, 'Subscriber profile not found.');

        return $subscriber;
    }
}
