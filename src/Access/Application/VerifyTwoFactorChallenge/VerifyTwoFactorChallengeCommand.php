<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\VerifyTwoFactorChallenge;

final readonly class VerifyTwoFactorChallengeCommand
{
    public function __construct(
        public readonly string $adminId,
        public readonly string $code,
        public readonly string $ipAddress,
    ) {}
}
