<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\EmailConfirmation;

use ValorePay\Customers\Domain\Customer\Customer;

final readonly class EmailConfirmationLink
{
    public function __construct(
        public Customer $customer,
        public string $link,
    ) {}
}
