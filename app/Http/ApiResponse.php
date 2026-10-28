<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

final class ApiResponse
{
    public static function success(string $message, ?JsonResource $data, int $status = 200): JsonResponse
    {
        return new JsonResponse([
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
