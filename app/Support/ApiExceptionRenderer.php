<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Maps any exception to the unified error envelope. Messages are written in English in the code
 * and translated by ApiResponse::error to the request language (Arabic by default).
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            // Rule messages come translated from lang/ar/validation.php; custom ones written in code are translated here.
            $errors = array_map(fn (array $messages): array => array_map(fn (string $m): string => __($m), $messages), $e->errors());

            return ApiResponse::error('VALIDATION_ERROR', 'The given data was invalid.', $errors, 422);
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

        if ($e instanceof ThrottleRequestsException) {
            $retryAfter = $e->getHeaders()['Retry-After'] ?? null;

            return ApiResponse::error('HTTP_429', 'Too many requests. Please try again later.', $retryAfter !== null ? ['retry_after' => (int) $retryAfter] : [], 429)
                ->withHeaders($e->getHeaders());
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return ApiResponse::error('HTTP_405', 'This method is not allowed for this route.', [], 405)->withHeaders($e->getHeaders());
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return ApiResponse::error('HTTP_'.$status, $e->getMessage() ?: 'Request failed.', [], $status);
        }

        $message = config('app.debug') ? $e->getMessage() : 'Server error.';

        return ApiResponse::error('SERVER_ERROR', $message, [], 500);
    }
}
