<?php

declare(strict_types=1);

use ValorePay\Ledger\Domain\LedgerTransaction\Exceptions\UnbalancedLedgerTransactionException;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerAccount;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerEntry;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerTransaction;

it('records a transaction whose entries sum zero', function (): void {
    $transaction = LedgerTransaction::record('transfer', 'transfer-1', [
        new LedgerEntry(LedgerAccount::cvu('cvu-1'), -40000),
        new LedgerEntry(LedgerAccount::bankSettlement('A'), 40000),
    ]);

    expect($transaction->entries())->toHaveCount(2)
        ->and($transaction->entries()[0]->account->value)->toBe('cvu:cvu-1')
        ->and($transaction->entries()[1]->account->value)->toBe('bank_settlement_A')
        ->and(LedgerAccount::openingBalance()->value)->toBe('opening_balance');
});

it('rejects entries that do not sum zero', function (): void {
    LedgerTransaction::record('transfer', 'transfer-1', [
        new LedgerEntry(LedgerAccount::cvu('cvu-1'), -40000),
        new LedgerEntry(LedgerAccount::bankSettlement('A'), 39999),
    ]);
})->throws(UnbalancedLedgerTransactionException::class);

it('rejects a transaction without entries', function (): void {
    LedgerTransaction::record('transfer', 'transfer-1', []);
})->throws(UnbalancedLedgerTransactionException::class);
