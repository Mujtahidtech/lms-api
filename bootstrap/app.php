<?php

declare(strict_types=1);

use App\Domain\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Domain\Identity\Http\Middleware\EnsureAdminSecret;
use App\Domain\Subscriptions\Http\Middleware\RequireFeature;
use App\Http\Middleware\AuthenticateFromCookie;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']],
    )
    ->withCommands([
        __DIR__.'/../app/Domain/Subscriptions/Console',
        __DIR__.'/../app/Domain/Commerce/Console',
        __DIR__.'/../app/Domain/Engagement/Console',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs before any route middleware, so auth:sanctum sees the cookie token as a Bearer token.
        $middleware->prepend(AuthenticateFromCookie::class);

        // This is an API with no login page: a signed-out request always gets 401 JSON, whatever its Accept header is.
        $middleware->redirectGuestsTo(fn (): ?string => null);

        $middleware->api(append: [
            SecurityHeaders::class,
            SetLocale::class,
        ]);

        $middleware->alias([
            'admin.secret' => EnsureAdminSecret::class,
            'account.active' => EnsureAccountIsActive::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'feature' => RequireFeature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            // Errors can happen before the locale middleware runs (e.g. unknown routes), so pick the language here too.
            $locale = SetLocale::apply($request);

            return tap(ApiExceptionRenderer::render($e), fn (JsonResponse $response) => $response->headers->set('Content-Language', $locale));
        });
    })->create();
