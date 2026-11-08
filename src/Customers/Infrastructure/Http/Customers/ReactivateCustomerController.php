<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\ReactivateCustomer\ReactivateCustomerCommand;
use ValorePay\Customers\Application\ReactivateCustomer\ReactivateCustomerHandler;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotDeactivatedException;

final class ReactivateCustomerController
{
    public function __construct(private readonly ReactivateCustomerHandler $handler) {}

    /**
     * @throws AuthenticationException
     * @throws MissingAbilityException
     * @throws CustomerNotFoundException
     * @throws CustomerNotDeactivatedException
     */
    public function __invoke(Request $request, string $customer): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $reactivated = $this->handler->handle(new ReactivateCustomerCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
        ));

        return ApiResponse::success('Customer reactivated.', new CustomerResource($reactivated));
    }
}
