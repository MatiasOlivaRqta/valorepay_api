<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\UpdateFee;

use ValorePay\Fees\Domain\Fee\FeeTerms;

final readonly class UpdateFeeCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $feeId,
        public FeeTerms $terms,
        public ?string $customerId,
        public ?string $cvuId,
        public string $code,
    ) {}
}
