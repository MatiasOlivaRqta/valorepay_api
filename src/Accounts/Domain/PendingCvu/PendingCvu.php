<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\PendingCvu;

use DateTimeImmutable;

final readonly class PendingCvu
{
    private function __construct(
        private string $customerId,
        private PendingCvuStatus $status,
        private int $attempts,
        private DateTimeImmutable $lastAttemptAt,
    ) {}

    public static function register(string $customerId, DateTimeImmutable $now): self
    {
        return new self($customerId, PendingCvuStatus::Pending, 1, $now);
    }

    public static function restore(PendingCvuState $state): self
    {
        return new self($state->customerId, $state->status, $state->attempts, $state->lastAttemptAt);
    }

    public function recordFailedAttempt(DateTimeImmutable $now): self
    {
        return new self($this->customerId, $this->status, $this->attempts + 1, $now);
    }

    public function markFailed(): self
    {
        return new self($this->customerId, PendingCvuStatus::Failed, $this->attempts, $this->lastAttemptAt);
    }

    public function customerId(): string
    {
        return $this->customerId;
    }

    public function status(): PendingCvuStatus
    {
        return $this->status;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function lastAttemptAt(): DateTimeImmutable
    {
        return $this->lastAttemptAt;
    }
}
