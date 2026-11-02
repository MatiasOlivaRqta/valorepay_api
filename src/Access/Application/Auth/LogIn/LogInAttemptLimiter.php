<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

interface LogInAttemptLimiter
{
    public function isLockedOut(string $ipAddress): bool;

    public function recordFailure(string $ipAddress): void;

    public function clear(string $ipAddress): void;
}
