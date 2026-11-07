<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\RequestPasswordLink;

use DateTimeImmutable;

final readonly class RequestPasswordLinkCommand
{
    public function __construct(
        public string $email,
        public DateTimeImmutable $now,
    ) {}
}
