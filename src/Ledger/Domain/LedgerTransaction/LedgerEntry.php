<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Domain\LedgerTransaction;

final readonly class LedgerEntry
{
    public function __construct(public LedgerAccount $account, public int $amountInCents) {}
}
