<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\IsCustomerActive;

use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class IsCustomerActiveHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers) {}

    public function handle(IsCustomerActiveQuery $query): bool
    {
        return $this->customers->isActive(new CustomerId($query->customerId));
    }
}
