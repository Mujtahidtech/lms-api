<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The API token as an httpOnly cookie for web clients.
 *
 * Every client gets the token only in the cookie, never in the JSON body, so page scripts
 * cannot read it. A native mobile app that cannot keep cookies can ask for the token in the
 * body with the header `X-Auth-Mode: token` and then send it as `Authorization: Bearer`.
 */
final class AuthCookie
{
    public static function name(): string
    {
        return (string) config('lms.auth_cookie.name', 'mujtahid_token');
    }

    public static function make(string $token): Cookie
    {
        return cookie(
            self::name(),
            $token,
            (int) config('lms.auth_cookie.minutes', 43200),
            '/',
            self::domain(),
            self::secure(),
            true,
            false,
            self::sameSite(),
        );
    }

    public static function forget(): Cookie
    {
        return cookie(self::name(), '', -2628000, '/', self::domain(), self::secure(), true, false, self::sameSite());
    }

    /** True when the client asked for the token in the body (native mobile apps). */
    public static function wantsBodyToken(Request $request): bool
    {
        return strtolower((string) $request->headers->get('X-Auth-Mode')) === 'token';
    }

    public static function isAllowedOrigin(string $origin): bool
    {
        $origin = rtrim($origin, '/');
        /** @var list<string> $allowed */
        $allowed = config('lms.frontend_urls', []);
        $allowed[] = (string) config('app.url');

        return in_array($origin, array_map(fn (string $url): string => rtrim($url, '/'), $allowed), true);
    }

    /**
     * Set the cookie on a sign-in response. The token stays out of the body unless the client
     * sent `X-Auth-Mode: token`.
     */
    public static function attach(Request $request, JsonResponse $response, string $token): JsonResponse
    {
        $response->withCookie(self::make($token));

        if (! self::wantsBodyToken($request)) {
            /** @var array<string, mixed> $payload */
            $payload = $response->getData(true);
            if (isset($payload['data']) && is_array($payload['data'])) {
                unset($payload['data']['token']);
                $payload['data']['auth'] = 'cookie';
                $response->setData($payload);
            }
        }

        return $response;
    }

    private static function domain(): ?string
    {
        $domain = config('lms.auth_cookie.domain');

        return is_string($domain) && $domain !== '' ? $domain : null;
    }

    private static function secure(): bool
    {
        return (bool) config('lms.auth_cookie.secure', false) || self::sameSite() === 'none';
    }

    private static function sameSite(): string
    {
        $value = strtolower((string) config('lms.auth_cookie.same_site', 'lax'));

        return in_array($value, ['lax', 'strict', 'none'], true) ? $value : 'lax';
    }
}
