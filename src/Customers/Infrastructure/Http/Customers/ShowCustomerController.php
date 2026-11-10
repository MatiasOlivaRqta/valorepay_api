<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\GetCustomer\GetCustomerCommand;
use ValorePay\Customers\Application\GetCustomer\GetCustomerHandler;

final class ShowCustomerController
{
    public function __construct(private readonly GetCustomerHandler $handler) {}

    /** @throws CustomerNotFoundException */
    public function __invoke(string $customer): JsonResponse
    {
        $customer = $this->handler->handle(new GetCustomerCommand($customer));

        return ApiResponse::success('Customer.', new CustomerResource($customer));
    }
}
