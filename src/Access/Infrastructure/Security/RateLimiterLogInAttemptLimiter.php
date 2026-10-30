<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use Illuminate\Cache\RateLimiter;
use ValorePay\Access\Application\LogIn\LogInAttemptLimiter;

final class RateLimiterLogInAttemptLimiter implements LogInAttemptLimiter
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function __construct(private readonly RateLimiter $rateLimiter) {}

    public function isLockedOut(string $email, string $ipAddress): bool
    {
        return $this->rateLimiter->tooManyAttempts($this->key($email, $ipAddress), self::MAX_ATTEMPTS);
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $this->rateLimiter->hit($this->key($email, $ipAddress), self::DECAY_SECONDS);
    }

    public function clear(string $email, string $ipAddress): void
    {
        $this->rateLimiter->clear($this->key($email, $ipAddress));
    }

    private function key(string $email, string $ipAddress): string
    {
        return 'admin-login:'.hash('sha256', $email.'|'.$ipAddress);
    }
}
