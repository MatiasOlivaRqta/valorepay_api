<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ReactivateCustomerCvus;

final readonly class ReactivateCustomerCvusCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
    ) {}
}
