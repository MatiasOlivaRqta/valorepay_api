<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Security;

use Illuminate\Cache\RateLimiter;
use ValorePay\Customers\Application\Contracts\LogInAttemptLimiterInterface;

final class RateLimiterLogInAttemptLimiter implements LogInAttemptLimiterInterface
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function __construct(private readonly RateLimiter $rateLimiter) {}

    public function isLockedOut(string $email, string $ipAddress): bool
    {
        return $this->rateLimiter->tooManyAttempts($this->emailKey($email), self::MAX_ATTEMPTS)
            || $this->rateLimiter->tooManyAttempts($this->ipKey($ipAddress), self::MAX_ATTEMPTS);
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $this->rateLimiter->hit($this->emailKey($email), self::DECAY_SECONDS);
        $this->rateLimiter->hit($this->ipKey($ipAddress), self::DECAY_SECONDS);
    }

    public function clear(string $email, string $ipAddress): void
    {
        $this->rateLimiter->clear($this->emailKey($email));
        $this->rateLimiter->clear($this->ipKey($ipAddress));
    }

    private function emailKey(string $email): string
    {
        return 'client-login:email:'.hash('sha256', mb_strtolower($email));
    }

    private function ipKey(string $ipAddress): string
    {
        return 'client-login:ip:'.hash('sha256', $ipAddress);
    }
}
