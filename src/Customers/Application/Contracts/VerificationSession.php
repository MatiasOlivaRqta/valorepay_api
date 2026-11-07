<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

final readonly class VerificationSession
{
    public function __construct(
        public string $sessionId,
        public string $url,
    ) {}
}
