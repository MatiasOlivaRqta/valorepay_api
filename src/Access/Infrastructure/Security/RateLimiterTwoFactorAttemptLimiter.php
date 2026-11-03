<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use Illuminate\Cache\RateLimiter;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\TwoFactorAttemptLimiter;

final class RateLimiterTwoFactorAttemptLimiter implements TwoFactorAttemptLimiter
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function __construct(private readonly RateLimiter $rateLimiter) {}

    public function isLockedOut(string $adminId): bool
    {
        return $this->rateLimiter->tooManyAttempts($this->key($adminId), self::MAX_ATTEMPTS);
    }

    public function recordFailure(string $adminId): void
    {
        $this->rateLimiter->hit($this->key($adminId), self::DECAY_SECONDS);
    }

    public function clear(string $adminId): void
    {
        $this->rateLimiter->clear($this->key($adminId));
    }

    private function key(string $adminId): string
    {
        return 'admin-two-factor:'.hash('sha256', $adminId);
    }
}
