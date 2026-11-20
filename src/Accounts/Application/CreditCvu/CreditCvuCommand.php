<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CreditCvu;

final readonly class CreditCvuCommand
{
    public function __construct(public string $cvuId, public int $amountInCents) {}
}
