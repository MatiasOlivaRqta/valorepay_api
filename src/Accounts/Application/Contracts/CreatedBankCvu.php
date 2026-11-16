<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

final readonly class CreatedBankCvu
{
    public function __construct(
        public CvuNumber $number,
        public Provider $provider,
    ) {}
}
