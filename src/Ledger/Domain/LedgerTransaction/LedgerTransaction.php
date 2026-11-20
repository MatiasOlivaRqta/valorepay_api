<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Domain\LedgerTransaction;

use ValorePay\Ledger\Domain\LedgerTransaction\Exceptions\UnbalancedLedgerTransactionException;

final readonly class LedgerTransaction
{
    /** @param  list<LedgerEntry>  $entries */
    private function __construct(public string $type, public string $referenceId, private array $entries) {}

    /** @param  list<LedgerEntry>  $entries */
    public static function record(string $type, string $referenceId, array $entries): self
    {
        if ($entries === []) {
            throw new UnbalancedLedgerTransactionException;
        }

        $sum = 0;

        foreach ($entries as $entry) {
            if (($entry->amountInCents > 0 && $sum > PHP_INT_MAX - $entry->amountInCents)
                || ($entry->amountInCents < 0 && $sum < PHP_INT_MIN - $entry->amountInCents)) {
                throw new UnbalancedLedgerTransactionException;
            }

            $sum += $entry->amountInCents;
        }

        if ($sum !== 0) {
            throw new UnbalancedLedgerTransactionException;
        }

        return new self($type, $referenceId, $entries);
    }

    /** @return list<LedgerEntry> */
    public function entries(): array
    {
        return $this->entries;
    }
}
