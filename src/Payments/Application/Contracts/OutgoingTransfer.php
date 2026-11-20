<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

final readonly class OutgoingTransfer
{
    public function __construct(
        public string $id,
        public string $provider,
        public string $originCvu,
        public BankAccount $destination,
        public int $amountInCents,
    ) {}
}
