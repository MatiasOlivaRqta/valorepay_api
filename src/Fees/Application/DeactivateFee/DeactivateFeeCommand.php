<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\DeactivateFee;

final readonly class DeactivateFeeCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $feeId,
        public string $code,
    ) {}
}
