<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\TwoFactorAttemptLimiterInterface;

final class FakeTwoFactorAttemptLimiter implements TwoFactorAttemptLimiterInterface
{
    private const MAX_ATTEMPTS = 5;

    /** @var array<string, int> */
    public array $failures = [];

    public function isLockedOut(string $customerId): bool
    {
        return ($this->failures[$customerId] ?? 0) >= self::MAX_ATTEMPTS;
    }

    public function recordFailure(string $customerId): void
    {
        $this->failures[$customerId] = ($this->failures[$customerId] ?? 0) + 1;
    }

    public function clear(string $customerId): void
    {
        unset($this->failures[$customerId]);
    }
}
