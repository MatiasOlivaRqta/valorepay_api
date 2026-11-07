<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\PasswordLink;

use ValorePay\Customers\Domain\Customer\Customer;

final readonly class PasswordLink
{
    public function __construct(
        public Customer $customer,
        public string $link,
    ) {}
}
