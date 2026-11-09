<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

use ValorePay\Fees\Domain\Fee\Exceptions\InvalidFeePercentageException;

final readonly class FeePercentage
{
    public function __construct(public int $basisPoints)
    {
        if ($basisPoints < 0 || $basisPoints > 10000) {
            throw new InvalidFeePercentageException;
        }
    }
}
