<?php

declare(strict_types=1);

use App\Domain\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Domain\Identity\Http\Middleware\EnsureAdminSecret;
use App\Domain\Subscriptions\Http\Middleware\RequireFeature;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

            if ($e instanceof ValidationException) {
                return ApiResponse::error('VALIDATION_ERROR', 'The given data was invalid.', $e->errors(), 422);
            }

            if ($e instanceof AuthenticationException) {
                return ApiResponse::error('UNAUTHENTICATED', 'Unauthenticated.', [], 401);
            }

            if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException || $e instanceof UnauthorizedException) {
                return ApiResponse::error('FORBIDDEN', $e->getMessage() ?: 'This action is unauthorized.', [], 403);
            }

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return ApiResponse::error('NOT_FOUND', 'Resource not found.', [], 404);
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();

                return ApiResponse::error('HTTP_'.$status, $e->getMessage() ?: 'Request failed.', [], $status);
            }

            $message = config('app.debug') ? $e->getMessage() : 'Server error.';

            return ApiResponse::error('SERVER_ERROR', $message, [], 500);
        });
    })->create();
