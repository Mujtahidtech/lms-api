<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     * Unified error response envelope. The message is translated to the request language
     * (lang/ar.json for Arabic; English text is the key, so English needs no file).
     *
     * @param  array<string, mixed>  $errors
     */
    public static function error(string $code, string $message, array $errors = [], int $status = 400): JsonResponse
    {
        $error = [
            'code' => $code,
            'message' => __($message),
        ];

        if ($errors !== []) {
            $error['errors'] = $errors;
        }

        return response()->json([
            'success' => false,
            'error' => $error,
        ], $status);
    }

    /**
     * Paginated success response: items under $key, pagination under meta.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @param  array<string, mixed>  $extra
     */
    public static function paginated(LengthAwarePaginator $paginator, string $key, ?callable $map = null, array $extra = []): JsonResponse
    {
        $items = collect($paginator->items());
        if ($map !== null) {
            $items = $items->map($map);
        }

        return self::success(array_merge($extra, [$key => $items->values()]), [
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public static function perPage(?Request $request = null, int $default = 20): int
    {
        $value = (int) (($request ?? request())->query('per_page', (string) $default));

        return min(max($value, 1), 100);
    }
}
