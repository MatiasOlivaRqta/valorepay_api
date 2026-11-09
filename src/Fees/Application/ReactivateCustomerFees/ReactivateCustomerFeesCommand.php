<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ReactivateCustomerFees;

final readonly class ReactivateCustomerFeesCommand
{
    public function __construct(
        public string $customerId,
        public string $adminId,
        public string $ipAddress,
    ) {}
}
