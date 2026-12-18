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
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return ApiResponse::error('UNAUTHENTICATED', 'Unauthenticated.', [], 401);
        }

        if ($user->status === AccountStatus::Pending) {
            return ApiResponse::error('ACCOUNT_PENDING_APPROVAL', 'Your account is pending supervisor approval.', [], 403);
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
