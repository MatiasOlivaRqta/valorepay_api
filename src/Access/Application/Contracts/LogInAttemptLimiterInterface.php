<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

interface LogInAttemptLimiterInterface
{
    public function isLockedOut(string $ipAddress): bool;

    public function recordFailure(string $ipAddress): void;

    public function clear(string $ipAddress): void;
}
