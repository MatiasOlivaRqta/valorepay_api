<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ListCustomers;

use ValorePay\Customers\Domain\Customer\CustomerPage;

final readonly class CustomerList
{
    /** @param list<string> $failedCvuCustomerIds */
    public function __construct(
        public CustomerPage $page,
        public array $failedCvuCustomerIds,
    ) {}
}
