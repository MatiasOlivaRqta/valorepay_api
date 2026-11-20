<?php

declare(strict_types=1);

namespace ValorePay\Payments\Domain\Transfer;

final readonly class NewTransfer
{
    public function __construct(
        public string $customerId,
        public string $sourceCvuId,
        public string $destinationCvu,
        public ?string $destinationAlias,
        public string $destinationCuit,
        public int $amountInCents,
        public string $idempotencyKey,
        public string $requestHash,
    ) {}
}
