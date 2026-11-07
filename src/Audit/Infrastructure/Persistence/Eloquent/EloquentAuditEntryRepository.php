<?php

declare(strict_types=1);

namespace ValorePay\Audit\Infrastructure\Persistence\Eloquent;

use ValorePay\Audit\Domain\AuditEntry\AuditEntry;
use ValorePay\Audit\Domain\AuditEntry\AuditEntryRepositoryInterface;

final class EloquentAuditEntryRepository implements AuditEntryRepositoryInterface
{
    public function append(AuditEntry $entry): void
    {
        AuditEntryModel::query()->create([
            'id' => $entry->id()?->value,
            'actor_type' => $entry->actorType()->value,
            'actor_id' => $entry->actorId(),
            'action' => $entry->action()->value,
            'ip_address' => $entry->ipAddress(),
            'occurred_at' => $entry->occurredAt(),
            'target_type' => $entry->target()?->type->value,
            'target_id' => $entry->target()?->id,
            'old_values' => $entry->oldValues(),
            'new_values' => $entry->newValues(),
        ]);
    }
}
