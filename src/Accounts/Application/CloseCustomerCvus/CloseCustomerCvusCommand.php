<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CloseCustomerCvus;

final readonly class CloseCustomerCvusCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
    ) {}
}
