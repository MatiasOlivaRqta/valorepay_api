<?php

declare(strict_types=1);

namespace ValorePay\Audit\Application\RecordAuditEntry;

final readonly class RecordAuditEntryCommand
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function __construct(
        public readonly string $actorType,
        public readonly string $actorId,
        public readonly string $action,
        public readonly string $ipAddress,
        public readonly ?string $targetType = null,
        public readonly ?string $targetId = null,
        public readonly ?array $oldValues = null,
        public readonly ?array $newValues = null,
    ) {}
}
