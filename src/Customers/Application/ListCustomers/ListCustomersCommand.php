<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ListCustomers;

final readonly class ListCustomersCommand
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 20,
        public ?string $search = null,
    ) {}
}
