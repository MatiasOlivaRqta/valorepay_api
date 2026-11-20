<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Ledger;

use Illuminate\Support\Str;
use ValorePay\Accounts\Application\Contracts\OpeningBalanceLedgerInterface;
use ValorePay\Ledger\Application\RecordLedgerTransaction\RecordLedgerEntry;
use ValorePay\Ledger\Application\RecordLedgerTransaction\RecordLedgerTransactionCommand;
use ValorePay\Ledger\Application\RecordLedgerTransaction\RecordLedgerTransactionHandler;

final class OpeningBalanceLedger implements OpeningBalanceLedgerInterface
{
    public function __construct(private readonly RecordLedgerTransactionHandler $ledger) {}

    public function record(string $cvuId, int $amountInCents): void
    {
        $this->ledger->handle(new RecordLedgerTransactionCommand('opening_balance', (string) Str::uuid7(), [
            new RecordLedgerEntry('cvu:'.$cvuId, $amountInCents),
            new RecordLedgerEntry('opening_balance', -$amountInCents),
        ]));
    }
}
