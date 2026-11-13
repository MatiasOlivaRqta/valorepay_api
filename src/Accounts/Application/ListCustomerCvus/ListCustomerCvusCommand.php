<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListCustomerCvus;

final readonly class ListCustomerCvusCommand
{
    public function __construct(
        public string $customerId,
        public int $page,
        public int $perPage,
    ) {}
}
