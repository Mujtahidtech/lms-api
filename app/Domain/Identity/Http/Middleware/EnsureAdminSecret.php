<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAdminSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = (string) config('services.mujtahid.admin_secret', '');
        $provided = (string) $request->header('X-Admin-Secret', '');

        if ($configured === '' || $provided === '' || ! hash_equals($configured, $provided)) {
            return ApiResponse::error('INVALID_ADMIN_SECRET', 'Valid X-Admin-Secret header is required.', [], 403);
        }

        return $next($request);
    }
}
