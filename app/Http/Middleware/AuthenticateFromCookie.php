<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\AuthCookie;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns the httpOnly auth cookie into a Bearer token so Sanctum and every existing
 * guard, device and logout check work the same for web and mobile clients.
 *
 * CSRF: a request signed in by cookie that changes data and carries an Origin (or Referer)
 * must come from an allowed frontend. Browsers always send Origin on such requests, so a
 * page on another site is refused; clients with neither header (Postman, curl, mobile) are
 * not browsers and pass. SameSite=Lax adds a second layer.
 *
 * Login and sign-up ignore any old cookie. A Bearer header always wins over the cookie.
 */
final class AuthenticateFromCookie
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /** Guest endpoints that issue a new token: an old cookie must not get in the way. */
    private const SIGN_IN_PATHS = ['api/*/auth/login', 'api/*/auth/*/register'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*', 'broadcasting/auth') || $request->is(...self::SIGN_IN_PATHS)) {
            return $next($request);
        }

        $token = $request->cookies->get(AuthCookie::name());
        $viaCookie = is_string($token) && $token !== '' && $request->bearerToken() === null;

        if ($viaCookie) {
            if (! in_array($request->getMethod(), self::SAFE_METHODS, true) && ! $this->fromAllowedOrigin($request)) {
                SetLocale::apply($request);

                return ApiResponse::error('CSRF_ORIGIN_MISMATCH', 'This request must come from the Mujtahid app.', [], 403);
            }

            $request->headers->set('Authorization', 'Bearer '.$token);
        }

        $response = $next($request);

        // A cookie whose token was revoked (logout elsewhere, suspended or deleted account) is cleared.
        if ($viaCookie && $response->getStatusCode() === 401) {
            $response->headers->setCookie(AuthCookie::forget());
        }

        return $response;
    }

    private function fromAllowedOrigin(Request $request): bool
    {
        $origin = $request->headers->get('Origin');
        if (is_string($origin) && $origin !== '') {
            return AuthCookie::isAllowedOrigin($origin);
        }

        $referer = $request->headers->get('Referer');
        if (is_string($referer) && $referer !== '') {
            $parts = parse_url($referer);

            return isset($parts['scheme'], $parts['host'])
                && AuthCookie::isAllowedOrigin($parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''));
        }

        // No Origin and no Referer: not a browser (Postman, curl, a mobile app).
        return true;
    }
}
