<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

final readonly class AdminId
{
    public function __construct(public readonly string $value)
    {
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $value) !== 1) {
            throw new \InvalidArgumentException('Invalid admin UUID.');
        }
    }
}
