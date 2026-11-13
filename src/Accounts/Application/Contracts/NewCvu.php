<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

final readonly class NewCvu
{
    public function __construct(
        public string $ownerName,
        public string $cuit,
        public string $personType,
    ) {}
}
