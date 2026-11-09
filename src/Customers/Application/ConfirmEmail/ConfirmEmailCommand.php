<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmEmail;

use DateTimeImmutable;

final readonly class ConfirmEmailCommand
{
    public function __construct(
        public string $token,
        public string $ipAddress,
        public DateTimeImmutable $now,
    ) {}
}
