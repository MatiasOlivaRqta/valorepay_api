<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\UpdateFee;

use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FixedFee;

final readonly class UpdateFeeCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $feeId,
        public FeePercentage $percentage,
        public FixedFee $fixedFee,
        public string $code,
    ) {}
}
