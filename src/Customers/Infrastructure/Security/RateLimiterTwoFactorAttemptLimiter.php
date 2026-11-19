<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Security;

use Illuminate\Cache\RateLimiter;
use ValorePay\Customers\Application\Contracts\TwoFactorAttemptLimiterInterface;

final class RateLimiterTwoFactorAttemptLimiter implements TwoFactorAttemptLimiterInterface
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function __construct(private readonly RateLimiter $rateLimiter) {}

    public function isLockedOut(string $customerId): bool
    {
        return $this->rateLimiter->tooManyAttempts($this->key($customerId), self::MAX_ATTEMPTS);
    }

    public function recordFailure(string $customerId): void
    {
        $this->rateLimiter->hit($this->key($customerId), self::DECAY_SECONDS);
    }

    public function clear(string $customerId): void
    {
        $this->rateLimiter->clear($this->key($customerId));
    }

    private function key(string $customerId): string
    {
        return 'client-two-factor:'.hash('sha256', $customerId);
    }
}
