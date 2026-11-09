<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ReactivateFee;

final readonly class ReactivateFeeCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $feeId,
    ) {}
}
