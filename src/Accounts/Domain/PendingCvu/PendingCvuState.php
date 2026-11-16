<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\PendingCvu;

use DateTimeImmutable;

final readonly class PendingCvuState
{
    public function __construct(
        public string $customerId,
        public PendingCvuStatus $status,
        public int $attempts,
        public DateTimeImmutable $lastAttemptAt,
    ) {}
}
