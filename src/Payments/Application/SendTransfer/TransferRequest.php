<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\SendTransfer;

final readonly class TransferRequest
{
    public function __construct(
        public string $sourceCvuId,
        public string $destination,
        public int $amountInCents,
        public string $totpCode,
    ) {}

    public function hash(): string
    {
        return hash('sha256', json_encode([
            $this->sourceCvuId, $this->destination, $this->amountInCents, $this->totpCode,
        ], JSON_THROW_ON_ERROR));
    }
}
