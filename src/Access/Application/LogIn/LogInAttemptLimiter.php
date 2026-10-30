<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogIn;

interface LogInAttemptLimiter
{
    public function isLockedOut(string $email, string $ipAddress): bool;

    public function recordFailure(string $email, string $ipAddress): void;

    public function clear(string $email, string $ipAddress): void;
}
