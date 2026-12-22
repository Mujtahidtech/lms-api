<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Middleware;

use App\Domain\Identity\Enums\AccountStatus;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAccountIsActive
{
    public const VIEW_ONLY = 'view_only';

    public const FULL = 'full';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return ApiResponse::error('UNAUTHENTICATED', 'Unauthenticated.', [], 401);
        }

        if ($user->status === AccountStatus::Pending) {
            // View-only until a supervisor approves the account: reads pass, every change is refused.
            if ($request->isMethodSafe()) {
                return $next($request);
            }

            return ApiResponse::error(
                'ACCOUNT_PENDING_APPROVAL',
                'Your account is waiting for supervisor approval. You can browse, but changes are disabled until it is approved.',
                ['access' => self::VIEW_ONLY],
                403,
            );
        }

        if ($user->status === AccountStatus::Rejected) {
            return ApiResponse::error('ACCOUNT_REJECTED', 'Your account registration was rejected.', [], 403);
        }

        if ($user->status !== AccountStatus::Active) {
            return ApiResponse::error('ACCOUNT_SUSPENDED', 'Your account is suspended.', [], 403);
        }

        return $next($request);
    }
}
