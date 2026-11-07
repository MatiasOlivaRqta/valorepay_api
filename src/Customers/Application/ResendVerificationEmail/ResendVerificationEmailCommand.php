<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ResendVerificationEmail;

use DateTimeImmutable;

final readonly class ResendVerificationEmailCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public DateTimeImmutable $now,
    ) {}
}
