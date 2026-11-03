<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge;

interface TwoFactorAttemptLimiter
{
    public function isLockedOut(string $adminId): bool;

    public function recordFailure(string $adminId): void;

    public function clear(string $adminId): void;
}
