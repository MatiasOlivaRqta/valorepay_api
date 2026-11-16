<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\DeactivateCustomerCvus;

final readonly class DeactivateCustomerCvusCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
    ) {}
}
