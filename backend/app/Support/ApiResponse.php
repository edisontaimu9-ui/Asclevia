<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * Single place that defines the JSON envelope for every API response.
 *
 * Success: { success: true,  message, data, meta }
 * Error:   { success: false, message, code, errors }
 */
final class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => (object) $meta,
        ], $status);
    }

    public static function created(mixed $data = null, string $message = 'Created'): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    /** @param array<int, mixed> $items Already-transformed items (e.g. from API Resources). */
    public static function paginated(LengthAwarePaginator $paginator, array $items, string $message = 'OK'): JsonResponse
    {
        return self::success($items, $message, 200, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public static function error(string $message, int $status, array $errors = [], string $code = 'error', array $headers = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => (object) $errors,
        ], $status, $headers);
    }
}
