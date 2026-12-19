<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every exception under /api/* in the standard error envelope.
 * Never leaks internals unless APP_DEBUG is on.
 */
final class ApiExceptionRenderer
{
    private const MESSAGES = [
        403 => ['forbidden', 'You are not authorised to perform this action.'],
        404 => ['not_found', 'Resource not found.'],
        405 => ['method_not_allowed', 'Method not allowed.'],
        419 => ['session_expired', 'Session expired.'],
        429 => ['too_many_requests', 'Too many requests. Please slow down.'],
    ];

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => self::isApi($request) || $request->expectsJson()
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! self::isApi($request)) {
                return null;
            }

            return ApiResponse::error('The given data was invalid.', 422, $e->errors(), 'validation_failed');
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! self::isApi($request)) {
                return null;
            }

            return ApiResponse::error('Unauthenticated.', 401, [], 'unauthenticated');
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! self::isApi($request)) {
                return null;
            }

            $status = $e->getStatusCode();
            [$code, $message] = self::MESSAGES[$status] ?? ['http_error', $e->getMessage() ?: 'Request failed.'];

            return ApiResponse::error($message, $status, [], $code, $e->getHeaders());
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! self::isApi($request) || config('app.debug')) {
                return null; // debug mode: let Laravel show details
            }

            return ApiResponse::error('Server error.', 500, [], 'server_error');
        });
    }

    private static function isApi(Request $request): bool
    {
        return $request->is('api/*');
    }
}
