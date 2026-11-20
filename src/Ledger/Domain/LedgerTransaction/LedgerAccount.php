<?php

declare(strict_types=1);

namespace ValorePay\Ledger\Domain\LedgerTransaction;

final readonly class LedgerAccount
{
    public function __construct(public string $value)
    {
        if (! in_array($value, ['opening_balance', 'bank_settlement_A', 'bank_settlement_B'], true)
            && preg_match('/\Acvu:.+\z/', $value) !== 1) {
            throw new \InvalidArgumentException('Invalid ledger account.');
        }
    }

    public static function cvu(string $id): self
    {
        return new self('cvu:'.$id);
    }

    public static function bankSettlement(string $provider): self
    {
        return new self('bank_settlement_'.$provider);
    }

    public static function openingBalance(): self
    {
        return new self('opening_balance');
    }
}
