<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $status = 200,
        array $links = [],
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($links !== []) {
            $payload['links'] = $links;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function created(
        mixed $data,
        string $message = 'Created'
    ): JsonResponse {
        return self::success($data, $message, 201);
    }

    public static function error(
        string $message,
        string $error,
        int $status = 400,
        array $errors = [],
        array $headers = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => $error,
            'errors' => (object) $errors,
        ], $status, $headers);
    }

    public static function noContent(): Response
    {
        return response()->noContent();
    }
}
