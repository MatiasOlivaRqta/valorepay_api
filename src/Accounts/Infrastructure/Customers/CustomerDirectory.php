<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Customers;

use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\GetCustomer\GetCustomerCommand;
use ValorePay\Customers\Application\GetCustomer\GetCustomerHandler;

final class CustomerDirectory implements CustomerDirectoryInterface
{
    public function __construct(private readonly GetCustomerHandler $handler) {}

    public function exists(string $customerId): bool
    {
        try {
            $this->handler->handle(new GetCustomerCommand($customerId));
        } catch (CustomerNotFoundException) {
            return false;
        }

        return true;
    }
}
