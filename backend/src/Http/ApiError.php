<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Every API error has the same JSON shape:
 * {"error": {"code": "out_of_stock", "message": "...", "details": {...}}}
 */
final class ApiError
{
    public static function response(int $status, string $code, string $message, array $details = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ([] !== $details) {
            $error['details'] = $details;
        }

        return new JsonResponse(['error' => $error], $status);
    }
}
