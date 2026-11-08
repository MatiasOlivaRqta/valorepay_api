<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\UpdateCustomer;

use ValorePay\Customers\Domain\Customer\Customer;

final readonly class UpdateCustomerResult
{
    public function __construct(
        public Customer $customer,
        public bool $confirmationLinkSent,
    ) {}
}
