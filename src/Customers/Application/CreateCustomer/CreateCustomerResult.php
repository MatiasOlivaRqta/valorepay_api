<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreateCustomer;

use ValorePay\Customers\Domain\Customer\Customer;

final readonly class CreateCustomerResult
{
    public function __construct(
        public Customer $customer,
        public bool $verificationLinkSent,
    ) {}
}
