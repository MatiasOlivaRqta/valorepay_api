<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetActiveCustomerIds;

use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class GetActiveCustomerIdsHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers) {}

    /** @return list<string> */
    public function handle(GetActiveCustomerIdsQuery $query): array
    {
        return $this->customers->activeIdsAmong($query->customerIds);
    }
}
