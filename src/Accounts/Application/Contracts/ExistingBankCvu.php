<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;

final readonly class ExistingBankCvu
{
    public function __construct(
        public CvuNumber $number,
        public ?Alias $alias,
    ) {}
}
