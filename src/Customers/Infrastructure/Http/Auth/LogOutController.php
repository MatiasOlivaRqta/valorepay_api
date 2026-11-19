<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Customers\Application\LogOut\LogOutCommand;
use ValorePay\Customers\Application\LogOut\LogOutHandler;

final class LogOutController
{
    public function __construct(private readonly LogOutHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;

        $this->handler->handle(new LogOutCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
            (string) $request->ip(),
        ));

        return ApiResponse::success('Logged out.', null)->withCookie(ClientTokenCookie::forget());
    }
}
