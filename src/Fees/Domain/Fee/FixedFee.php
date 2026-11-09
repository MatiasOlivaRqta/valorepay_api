<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

use ValorePay\Fees\Domain\Fee\Exceptions\InvalidFixedFeeException;

final readonly class FixedFee
{
    public function __construct(public int $cents)
    {
        if ($cents < 0) {
            throw new InvalidFixedFeeException;
        }
    }
}
