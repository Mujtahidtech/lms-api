<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    /**
     * Unified success response envelope.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function success(mixed $data = null, array $meta = [], int $status = 200): JsonResponse
    {
        $payload = [
            'success' => true,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * Unified error response envelope.
     *
     * @param  array<string, mixed>  $errors
     */
    public static function error(string $code, string $message, array $errors = [], int $status = 400): JsonResponse
    {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($errors !== []) {
            $error['errors'] = $errors;
        }

        return response()->json([
            'success' => false,
            'error' => $error,
        ], $status);
    }
}
