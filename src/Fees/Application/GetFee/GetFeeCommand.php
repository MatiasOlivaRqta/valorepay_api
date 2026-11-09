<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\GetFee;

final readonly class GetFeeCommand
{
    public function __construct(public string $feeId) {}
}
