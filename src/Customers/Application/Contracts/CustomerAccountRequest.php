<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

final readonly class CustomerAccountRequest
{
    public function __construct(
        public string $customerId,
        public string $ownerName,
        public ?string $cuit,
        public string $personType,
    ) {}
}
