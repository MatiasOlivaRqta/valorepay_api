<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

final readonly class CustomerFilters
{
    public function __construct(
        public ?string $search = null,
        public CustomerDeletedFilter $deleted = CustomerDeletedFilter::Without,
        public ?bool $transfer = null,
        public ?bool $active = null,
    ) {}
}
