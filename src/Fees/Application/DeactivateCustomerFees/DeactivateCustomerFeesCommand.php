<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\DeactivateCustomerFees;

final readonly class DeactivateCustomerFeesCommand
{
    public function __construct(
        public string $customerId,
        public string $adminId,
        public string $ipAddress,
    ) {}
}
