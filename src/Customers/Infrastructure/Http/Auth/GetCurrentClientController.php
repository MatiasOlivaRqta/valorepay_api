<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Customers\Application\GetCustomer\GetCustomerCommand;
use ValorePay\Customers\Application\GetCustomer\GetCustomerHandler;

final class GetCurrentClientController
{
    public function __construct(private readonly GetCustomerHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;
        $customer = $this->handler->handle(new GetCustomerCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
        ));

        return ApiResponse::success('Current client.', new ClientResource($customer));
    }
}
