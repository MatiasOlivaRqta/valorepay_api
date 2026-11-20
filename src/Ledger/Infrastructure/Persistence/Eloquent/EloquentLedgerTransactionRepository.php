<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerTransaction;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerTransactionRepositoryInterface;

final class EloquentLedgerTransactionRepository implements LedgerTransactionRepositoryInterface
{
    public function record(LedgerTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction): void {
            $id = (string) Str::uuid7();
            $createdAt = now();
            DB::table('ledger_transactions')->insert([
                'id' => $id, 'type' => $transaction->type,
                'reference_id' => $transaction->referenceId, 'created_at' => $createdAt,
            ]);

            foreach ($transaction->entries() as $entry) {
                DB::table('ledger_entries')->insert([
                    'id' => (string) Str::uuid7(), 'ledger_transaction_id' => $id,
                    'account' => $entry->account->value, 'amount_in_cents' => $entry->amountInCents,
                    'created_at' => $createdAt,
                ]);
            }
        });
    }
}
