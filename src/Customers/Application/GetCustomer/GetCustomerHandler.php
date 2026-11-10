<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetCustomer;

use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class GetCustomerHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers) {}

    public function handle(GetCustomerCommand $command): Customer
    {
        return $this->customers->findById(new CustomerId($command->customerId)) ?? throw new CustomerNotFoundException;
    }
}
