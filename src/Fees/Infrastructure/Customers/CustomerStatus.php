<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Customers;

use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\GetActiveCustomerIds\GetActiveCustomerIdsHandler;
use ValorePay\Customers\Application\GetActiveCustomerIds\GetActiveCustomerIdsQuery;
use ValorePay\Customers\Application\GetCustomer\GetCustomerCommand;
use ValorePay\Customers\Application\GetCustomer\GetCustomerHandler;
use ValorePay\Customers\Application\IsCustomerActive\IsCustomerActiveHandler;
use ValorePay\Customers\Application\IsCustomerActive\IsCustomerActiveQuery;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;

final class CustomerStatus implements CustomerStatusInterface
{
    public function __construct(
        private readonly IsCustomerActiveHandler $handler,
        private readonly GetActiveCustomerIdsHandler $activeIdsHandler,
        private readonly GetCustomerHandler $getCustomer,
    ) {}

    public function exists(string $customerId): bool
    {
        try {
            $this->getCustomer->handle(new GetCustomerCommand($customerId));
        } catch (CustomerNotFoundException) {
            return false;
        }

        return true;
    }

    public function isActive(string $customerId): bool
    {
        return $this->handler->handle(new IsCustomerActiveQuery($customerId));
    }

    /**
     * @param  list<string>  $customerIds
     * @return list<string>
     */
    public function activeIds(array $customerIds): array
    {
        return $this->activeIdsHandler->handle(new GetActiveCustomerIdsQuery($customerIds));
    }
}
