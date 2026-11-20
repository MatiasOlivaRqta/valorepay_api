<?php

declare(strict_types=1);

namespace ValorePay\Payments\Domain\Transfer;

use DateTimeImmutable;

final readonly class TransferState
{
    public function __construct(
        public NewTransfer $details,
        public TransferStatus $status,
        public ?string $bankTransferId,
        public DateTimeImmutable $createdAt,
    ) {}
}
