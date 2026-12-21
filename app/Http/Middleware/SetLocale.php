<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public const DEFAULT = 'ar';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::apply($request);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    /** Pick ar or en from Accept-Language (Arabic when missing or unknown) and make it the app locale. */
    public static function apply(Request $request): string
    {
        $header = strtolower(substr((string) $request->header('Accept-Language', ''), 0, 2));
        $locale = in_array($header, self::SUPPORTED, true) ? $header : self::DEFAULT;
        app()->setLocale($locale);

        return $locale;
    }
}
