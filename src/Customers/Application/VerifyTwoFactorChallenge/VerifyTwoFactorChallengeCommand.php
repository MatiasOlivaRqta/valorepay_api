<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\VerifyTwoFactorChallenge;

final readonly class VerifyTwoFactorChallengeCommand
{
    public function __construct(
        public string $customerId,
        public string $code,
        public string $ipAddress,
    ) {}
}
