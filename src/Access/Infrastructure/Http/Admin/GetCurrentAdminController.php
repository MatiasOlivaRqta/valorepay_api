<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Admin;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Access\Application\Admin\GetCurrentAdmin\GetCurrentAdminCommand;
use ValorePay\Access\Application\Admin\GetCurrentAdmin\GetCurrentAdminHandler;

final class GetCurrentAdminController
{
    public function __construct(private readonly GetCurrentAdminHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $admin = $this->handler->handle(new GetCurrentAdminCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
        ));

        return ApiResponse::success('Current admin.', new AdminResource($admin));
    }
}
