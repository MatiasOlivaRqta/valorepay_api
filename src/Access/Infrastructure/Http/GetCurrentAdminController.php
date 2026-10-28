<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Access\Application\GetCurrentAdmin\GetCurrentAdminCommand;
use ValorePay\Access\Application\GetCurrentAdmin\GetCurrentAdminHandler;

final class GetCurrentAdminController
{
    public function __construct(private readonly GetCurrentAdminHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $admin = $this->handler->handle(new GetCurrentAdminCommand(
            (string) $request->user('admin')->getAuthIdentifier(),
        ));

        return ApiResponse::success('Current admin.', new AdminResource($admin));
    }
}
