<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface TwoFactorAttemptLimiterInterface
{
    public function isLockedOut(string $customerId): bool;

    public function recordFailure(string $customerId): void;

    public function clear(string $customerId): void;
}
