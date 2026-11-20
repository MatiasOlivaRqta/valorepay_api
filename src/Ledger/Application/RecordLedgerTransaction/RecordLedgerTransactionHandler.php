<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Application\RecordLedgerTransaction;

use ValorePay\Ledger\Domain\LedgerTransaction\LedgerAccount;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerEntry;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerTransaction;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerTransactionRepositoryInterface;

final class RecordLedgerTransactionHandler
{
    public function __construct(private readonly LedgerTransactionRepositoryInterface $transactions) {}

    public function handle(RecordLedgerTransactionCommand $command): void
    {
        $this->transactions->record(LedgerTransaction::record(
            $command->type,
            $command->referenceId,
            array_map(fn (RecordLedgerEntry $entry): LedgerEntry => new LedgerEntry(
                new LedgerAccount($entry->account), $entry->amountInCents,
            ), $command->entries),
        ));
    }
}
