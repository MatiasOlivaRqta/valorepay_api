<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

interface AuditEntryRepositoryInterface
{
    public function append(AuditEntry $entry): void;
}
