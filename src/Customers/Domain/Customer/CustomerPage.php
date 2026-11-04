<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

final readonly class CustomerPage
{
    /** @param list<Customer> $customers */
    public function __construct(
        public array $customers,
        public int $total,
        public int $page,
        public int $perPage,
        public int $lastPage,
    ) {}
}
