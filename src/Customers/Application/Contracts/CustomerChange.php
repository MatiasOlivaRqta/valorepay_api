<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

use ValorePay\Customers\Domain\Customer\Customer;

final readonly class CustomerChange
{
    public function __construct(
        public Customer $before,
        public Customer $after,
    ) {}
}
