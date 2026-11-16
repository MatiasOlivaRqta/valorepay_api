<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

final class ApiResponse
{
    /** @param array<string, mixed> $meta */
    public static function paginated(string $message, AnonymousResourceCollection $data, array $meta): JsonResponse
    {
        return new JsonResponse([
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ]);
    }

    public static function success(string $message, ?JsonResource $data, int $status = 200): JsonResponse
    {
        return new JsonResponse([
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
