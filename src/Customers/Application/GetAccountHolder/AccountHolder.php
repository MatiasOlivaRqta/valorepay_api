<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetAccountHolder;

final readonly class AccountHolder
{
    public function __construct(
        public bool $active,
        public string $ownerName,
        public ?string $cuit,
        public string $personType,
    ) {}
}
