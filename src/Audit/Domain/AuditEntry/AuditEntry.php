<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

use DateTimeImmutable;

final class AuditEntry
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function __construct(
        private readonly ?AuditEntryId $id,
        private readonly ActorType $actorType,
        private readonly string $actorId,
        private readonly AuditAction $action,
        private readonly string $ipAddress,
        private readonly DateTimeImmutable $occurredAt,
        private readonly ?AuditTarget $target = null,
        private readonly ?array $oldValues = null,
        private readonly ?array $newValues = null,
    ) {}

    public function id(): ?AuditEntryId
    {
        return $this->id;
    }

    public function actorType(): ActorType
    {
        return $this->actorType;
    }

    public function actorId(): string
    {
        return $this->actorId;
    }

    public function action(): AuditAction
    {
        return $this->action;
    }

    public function ipAddress(): string
    {
        return $this->ipAddress;
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function target(): ?AuditTarget
    {
        return $this->target;
    }

    /** @return array<string, mixed>|null */
    public function oldValues(): ?array
    {
        return $this->oldValues;
    }

    /** @return array<string, mixed>|null */
    public function newValues(): ?array
    {
        return $this->newValues;
    }
}
