<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListOwnCvus;

final readonly class ListOwnCvusCommand
{
    public function __construct(
        public string $customerId,
        public int $page,
        public int $perPage,
    ) {}
}
