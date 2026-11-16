<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\CreateFee;

use ValorePay\Fees\Domain\Fee\FeeTerms;

final readonly class CreateFeeCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public FeeTerms $terms,
        public ?string $customerId = null,
        public ?string $cvuId = null,
    ) {}
}
