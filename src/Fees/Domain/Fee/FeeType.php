<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

enum FeeType: string
{
    case Deposit = 'DEP';
    case Withdrawal = 'WDW';
}
