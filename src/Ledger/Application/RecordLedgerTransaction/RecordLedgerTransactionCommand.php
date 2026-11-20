<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Application\RecordLedgerTransaction;

final readonly class RecordLedgerTransactionCommand
{
    /** @param  list<RecordLedgerEntry>  $entries */
    public function __construct(public string $type, public string $referenceId, public array $entries) {}
}
