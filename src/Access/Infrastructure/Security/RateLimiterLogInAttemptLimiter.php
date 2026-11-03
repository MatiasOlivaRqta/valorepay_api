<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use Illuminate\Cache\RateLimiter;
use ValorePay\Access\Application\Contracts\LogInAttemptLimiterInterface;

final class RateLimiterLogInAttemptLimiter implements LogInAttemptLimiterInterface
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function __construct(private readonly RateLimiter $rateLimiter) {}

    public function isLockedOut(string $ipAddress): bool
    {
        return $this->rateLimiter->tooManyAttempts($this->key($ipAddress), self::MAX_ATTEMPTS);
    }

    public function recordFailure(string $ipAddress): void
    {
        $this->rateLimiter->hit($this->key($ipAddress), self::DECAY_SECONDS);
    }

    public function clear(string $ipAddress): void
    {
        $this->rateLimiter->clear($this->key($ipAddress));
    }

    private function key(string $ipAddress): string
    {
        return 'admin-login:'.hash('sha256', $ipAddress);
    }
}
