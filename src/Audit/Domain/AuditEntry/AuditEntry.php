<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

use DateTimeImmutable;

final class AuditEntry
{
    public function __construct(
        private readonly ?AuditEntryId $id,
        private readonly ActorType $actorType,
        private readonly string $actorId,
        private readonly AuditAction $action,
        private readonly string $ipAddress,
        private readonly DateTimeImmutable $occurredAt,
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
}
