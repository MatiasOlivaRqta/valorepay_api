<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use DateTimeImmutable;

final readonly class RecoveryCode
{
    public function __construct(
        public string $hash,
        public ?DateTimeImmutable $usedAt = null,
    ) {}

    public function isUsed(): bool
    {
        return $this->usedAt !== null;
    }

    public function markUsed(DateTimeImmutable $at): self
    {
        return new self($this->hash, $at);
    }
}
