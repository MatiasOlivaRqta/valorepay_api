<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Domain\LedgerTransaction;

interface LedgerTransactionRepositoryInterface
{
    public function record(LedgerTransaction $transaction): void;
}
