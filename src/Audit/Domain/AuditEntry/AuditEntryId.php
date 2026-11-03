<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

final readonly class AuditEntryId
{
    public function __construct(public readonly string $value)
    {
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $value) !== 1) {
            throw new \InvalidArgumentException('Invalid audit entry UUID.');
        }
    }
}
