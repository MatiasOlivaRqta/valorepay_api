<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Auth;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Access\Application\LogOut\LogOutCommand;
use ValorePay\Access\Application\LogOut\LogOutHandler;

final class LogOutController
{
    public function __construct(private readonly LogOutHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $this->handler->handle(new LogOutCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
        ));

        return ApiResponse::success('Logged out.', null);
    }
}
