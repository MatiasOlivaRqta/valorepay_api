<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

final readonly class FeeTerms
{
    public function __construct(
        public FeeType $type,
        public FeeMethod $method,
        public FeePercentage $percentage,
        public FixedFee $fixedFee,
    ) {}
}
