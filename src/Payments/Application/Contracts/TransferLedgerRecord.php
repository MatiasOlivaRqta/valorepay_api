<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

final readonly class TransferLedgerRecord
{
    public function __construct(
        public string $transferId,
        public string $cvuId,
        public string $provider,
        public int $amountInCents,
        public bool $reversal = false,
    ) {}
}
