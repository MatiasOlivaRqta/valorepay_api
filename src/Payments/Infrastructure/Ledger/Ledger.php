<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Ledger;

use ValorePay\Ledger\Application\RecordLedgerTransaction\RecordLedgerEntry;
use ValorePay\Ledger\Application\RecordLedgerTransaction\RecordLedgerTransactionCommand;
use ValorePay\Ledger\Application\RecordLedgerTransaction\RecordLedgerTransactionHandler;
use ValorePay\Payments\Application\Contracts\LedgerInterface;
use ValorePay\Payments\Application\Contracts\TransferLedgerRecord;

final class Ledger implements LedgerInterface
{
    public function __construct(private readonly RecordLedgerTransactionHandler $handler) {}

    public function record(TransferLedgerRecord $record): void
    {
        $cvuAmount = $record->reversal ? $record->amountInCents : -$record->amountInCents;
        $this->handler->handle(new RecordLedgerTransactionCommand(
            $record->reversal ? 'transfer_reversal' : 'transfer', $record->transferId, [
                new RecordLedgerEntry('cvu:'.$record->cvuId, $cvuAmount),
                new RecordLedgerEntry('bank_settlement_'.$record->provider, -$cvuAmount),
            ],
        ));
    }
}
