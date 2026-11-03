<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

interface TwoFactorAttemptLimiterInterface
{
    public function isLockedOut(string $adminId): bool;

    public function recordFailure(string $adminId): void;

    public function clear(string $adminId): void;
}
