<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

final readonly class CustomerFilters
{
    public function __construct(
        public ?string $search = null,
        public ?CustomerStatusFilter $status = null,
        public ?bool $transfer = null,
    ) {}
}
