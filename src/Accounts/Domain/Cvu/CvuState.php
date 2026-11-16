<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

use DateTimeImmutable;

final readonly class CvuState
{
    public function __construct(
        public CvuId $id,
        public string $customerId,
        public Provider $provider,
        public CvuNumber $number,
        public ?Alias $alias,
        public int $balanceInCents,
        public bool $active,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $closedAt,
        public bool $deactivatedWithCustomer = false,
    ) {}
}
