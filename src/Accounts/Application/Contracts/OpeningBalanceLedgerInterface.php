<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

interface OpeningBalanceLedgerInterface
{
    public function record(string $cvuId, int $amountInCents): void;
}
