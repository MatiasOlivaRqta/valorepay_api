<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreatePassword;

use DateTimeImmutable;

final readonly class CreatePasswordCommand
{
    public function __construct(
        public string $token,
        public string $password,
        public DateTimeImmutable $now,
    ) {}
}
