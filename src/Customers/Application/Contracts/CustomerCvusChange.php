<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

final readonly class CustomerCvusChange
{
    public function __construct(
        public string $customerId,
        public string $adminId,
        public string $ipAddress,
    ) {}
}
