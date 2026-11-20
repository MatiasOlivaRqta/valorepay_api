<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Application\RecordLedgerTransaction;

final readonly class RecordLedgerEntry
{
    public function __construct(public string $account, public int $amountInCents) {}
}
