<?php

declare(strict_types=1);

use App\Domain\Subscriptions\Enums\SubscriptionStatus;
use App\Domain\Subscriptions\Http\Middleware\RequireFeature;
use App\Domain\Subscriptions\Models\Subscription;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function subscriptions(): SubscriptionService
{
    return app(SubscriptionService::class);
}

describe('Plan and Subscription models', function (): void {
    it('finds a price by key', function (): void {
        $plan = unitPlan();

        expect($plan->price('1m'))->toMatchArray(['months' => 1, 'price_cents' => 50000])
            ->and($plan->price('missing'))->toBeNull()
            ->and($plan->price(null))->toBeNull();
    });

    it('merges custom features over plan features', function (): void {
        $subscription = new Subscription(['custom_features' => ['max_students' => 5, 'extra' => true]]);
        $subscription->setRelation('plan', unitPlan(['max_students' => 100, 'has_live' => false]));

        expect($subscription->effectiveFeatures())->toMatchArray(['max_students' => 5, 'extra' => true, 'has_live' => false]);
    });

    it('treats trialing, active and past_due as usable', function (): void {
        expect(SubscriptionStatus::usable())->toEqualCanonicalizing(['trialing', 'active', 'past_due']);
    });
});

describe('SubscriptionService', function (): void {
    it('grants a paid period that ends after the plan months', function (): void {
        $teacher = unitTeacher(false);
        $sub = subscriptions()->grant($teacher, unitPlan(), '1m', null);

        expect($sub->status)->toBe(SubscriptionStatus::Active)
            ->and($sub->amount_cents)->toBe(50000)
            ->and($sub->ends_at->toDateString())->toBe(now()->addMonthNoOverflow()->toDateString());
    });

    it('grants a trial for the given days', function (): void {
        $sub = subscriptions()->grant(unitTeacher(false), unitPlan(), null, 14);

        expect($sub->status)->toBe(SubscriptionStatus::Trialing)
            ->and($sub->trial_ends_at->toDateString())->toBe(now()->addDays(14)->toDateString());
    });

    it('rejects an unknown price key', function (): void {
        expect(fn () => subscriptions()->grant(unitTeacher(false), unitPlan(), 'nope', null))->toThrow(ValidationException::class);
    });

    it('closes the previous subscription when a new one is granted', function (): void {
        $teacher = unitTeacher();
        $first = subscriptions()->current($teacher);

        $second = subscriptions()->grant($teacher, unitPlan(), '1m', null);

        expect(subscriptions()->current($teacher)->id)->toBe($second->id)
            ->and($first->refresh()->status)->not->toBe(SubscriptionStatus::Active);
    });

    it('checkout stays pending; activation queues the renewal after the running period', function (): void {
        $teacher = unitTeacher();
        $running = subscriptions()->current($teacher);
        $pending = subscriptions()->checkout($teacher, unitPlan(), '1m');

        expect($pending->status)->toBe(SubscriptionStatus::Pending);

        $active = subscriptions()->activate($pending, unitSupervisor(), 50000);
        expect($active->status)->toBe(SubscriptionStatus::Active)
            ->and($active->starts_at->toDateString())->toBe($running->ends_at->toDateString())
            ->and(fn () => subscriptions()->activate($active, unitSupervisor()))->toThrow(ValidationException::class);
    });

    it('reports features and limits (-1 = unlimited)', function (): void {
        $teacher = unitTeacher(unitPlan(['has_live' => false, 'max_courses' => 3]));

        expect(subscriptions()->hasFeature($teacher, 'has_exams'))->toBeTrue()
            ->and(subscriptions()->hasFeature($teacher, 'has_live'))->toBeFalse()
            ->and(subscriptions()->hasFeature($teacher, 'unknown'))->toBeFalse()
            ->and(subscriptions()->limit($teacher, 'max_courses'))->toBe(3)
            ->and(subscriptions()->limit($teacher, 'not_set'))->toBe(-1);
    });

    it('asserts limits with 402', function (): void {
        $teacher = unitTeacher(unitPlan(['max_courses' => 2]));

        subscriptions()->assertWithinLimit($teacher, 'max_courses', 1);
        subscriptions()->assertWithinLimit($teacher, 'unlimited_key', 1_000_000);
        subscriptions()->assertWithinLimit(unitTeacher(false), 'max_courses', 1_000_000);

        expect(fn () => subscriptions()->assertWithinLimit($teacher, 'max_courses', 2))
            ->toThrow(fn (HttpException $e) => expect($e->getStatusCode())->toBe(402));
    });

    it('moves expired subscriptions to past_due, then suspended after grace', function (): void {
        $teacher = unitTeacher();

        $this->travel(32)->days();
        expect(subscriptions()->sync())->toBe(['past_due' => 1, 'suspended' => 0])
            ->and(subscriptions()->current($teacher)->status)->toBe(SubscriptionStatus::PastDue);

        $this->travel((int) config('lms.subscription.grace_days', 7) + 1)->days();
        expect(subscriptions()->sync())->toBe(['past_due' => 0, 'suspended' => 1])
            ->and(subscriptions()->current($teacher))->toBeNull()
            ->and(fn () => subscriptions()->assertWithinLimit($teacher, 'max_courses', 0))->toThrow(HttpException::class);
    });

    it('summarises the subscription for /me', function (): void {
        $summary = subscriptions()->summary(unitTeacher());

        expect($summary)->toHaveKeys(['subscription', 'features'])
            ->and($summary['features']['has_exams'])->toBeTrue();
    });
});

describe('RequireFeature middleware', function (): void {
    function runFeature(User $user, string $method, string $feature, string $mode = 'write'): int
    {
        $request = Request::create('/x', $method);
        $request->setUserResolver(fn () => $user);

        return app(RequireFeature::class)->handle($request, fn () => response('ok'), $feature, $mode)->getStatusCode();
    }

    it('blocks writes for features outside the plan with 402', function (): void {
        $user = unitTeacher(unitPlan(['has_live' => false]))->user;

        expect(runFeature($user, 'POST', 'has_live'))->toBe(402)
            ->and(runFeature($user, 'POST', 'has_exams'))->toBe(200)
            ->and(runFeature($user, 'GET', 'has_live'))->toBe(200)
            ->and(runFeature($user, 'GET', 'has_live', 'all'))->toBe(402);
    });

    it('lets supervisors through', function (): void {
        expect(runFeature(unitSupervisor(), 'POST', 'has_live'))->toBe(200);
    });
});
