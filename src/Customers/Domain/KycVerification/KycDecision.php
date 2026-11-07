<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\KycVerification;

final readonly class KycDecision
{
    public function __construct(
        public string $status,
        public ?string $code,
        public ?string $reason,
    ) {}
}
