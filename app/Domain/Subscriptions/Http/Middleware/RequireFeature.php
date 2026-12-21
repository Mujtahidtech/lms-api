<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Http\Middleware;

use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Support\Access;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('feature:has_chapters'). Applies only to write requests unless ",all" is appended.
 */
final class RequireFeature
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function handle(Request $request, Closure $next, string $feature, string $mode = 'write'): Response
    {
        $user = $request->user();
        if (! $user || $user->isSupervisor()) {
            return $next($request);
        }

        if ($mode !== 'all' && $request->isMethodSafe()) {
            return $next($request);
        }

        $subscriber = Access::subscriber($user);
        if (! $subscriber || ! $this->subscriptions->hasFeature($subscriber, $feature)) {
            return ApiResponse::error('FEATURE_NOT_IN_PLAN', __('Your plan does not include this feature (:feature).', ['feature' => $feature]), ['feature' => [$feature]], 402);
        }

        return $next($request);
    }
}
