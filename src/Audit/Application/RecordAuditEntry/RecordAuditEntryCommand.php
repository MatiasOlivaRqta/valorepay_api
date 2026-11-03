<?php

declare(strict_types=1);

namespace ValorePay\Audit\Application\RecordAuditEntry;

final readonly class RecordAuditEntryCommand
{
    public function __construct(
        public readonly string $actorType,
        public readonly string $actorId,
        public readonly string $action,
        public readonly string $ipAddress,
    ) {}
}
