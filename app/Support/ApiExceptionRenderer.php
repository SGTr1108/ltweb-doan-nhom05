<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\BusinessException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class ApiExceptionRenderer
{
    public static function shouldRenderJson(
        Request $request
    ): bool {
        return $request->is('api/v1', 'api/v1/*')
            || $request->expectsJson();
    }

    public static function render(
        Throwable $exception,
        Request $request,
        Response $response
    ): Response {
        if (!self::shouldRenderJson($request)) {
            return $response;
        }

        if ($exception instanceof BusinessException) {
            return ApiResponse::error(
                $exception->getMessage(),
                $exception->errorCode,
                $exception->httpStatus,
                $exception->errors
            );
        }

        if ($exception instanceof ValidationException) {
            return ApiResponse::error(
                'Validation failed.',
                'VALIDATION_ERROR',
                422,
                $exception->errors()
            );
        }

        $status = $response->getStatusCode();

        if ($status < 400) {
            return $response;
        }

        [$code, $message] = match ($status) {
            400 => ['BAD_REQUEST', 'Invalid request.'],
            401 => ['UNAUTHENTICATED', 'Authentication required.'],
            403 => ['FORBIDDEN', 'Access denied.'],
            404 => ['NOT_FOUND', 'Resource not found.'],
            405 => ['METHOD_NOT_ALLOWED', 'Method not allowed.'],
            409 => ['CONFLICT', 'Resource conflict.'],
            419 => ['CSRF_TOKEN_MISMATCH', 'Session expired or invalid token.'],
            422 => ['VALIDATION_ERROR', 'Validation failed.'],
            429 => ['TOO_MANY_REQUESTS', 'Too many requests.'],
            503 => ['SERVICE_UNAVAILABLE', 'Service unavailable.'],
            default => $status >= 500
                ? ['SERVER_ERROR', 'Internal server error.']
                : ['REQUEST_FAILED', 'Request failed.'],
        };

        $headers = [];

        foreach ([
            'Retry-After',
            'Allow',
            'WWW-Authenticate',
            'X-RateLimit-Limit',
            'X-RateLimit-Remaining',
            'X-RateLimit-Reset',
        ] as $name) {
            if ($response->headers->has($name)) {
                $headers[$name] = $response->headers->get($name);
            }
        }

        return ApiResponse::error(
            $message,
            $code,
            $status,
            [],
            $headers
        );
    }
}
