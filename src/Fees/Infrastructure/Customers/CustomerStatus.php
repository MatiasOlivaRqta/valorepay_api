<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Customers;

use ValorePay\Customers\Application\IsCustomerActive\IsCustomerActiveHandler;
use ValorePay\Customers\Application\IsCustomerActive\IsCustomerActiveQuery;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;

final class CustomerStatus implements CustomerStatusInterface
{
    public function __construct(private readonly IsCustomerActiveHandler $handler) {}

    public function isActive(string $customerId): bool
    {
        return $this->handler->handle(new IsCustomerActiveQuery($customerId));
    }
}
