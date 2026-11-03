<?php

declare(strict_types=1);

namespace ValorePay\Audit\Application\RecordAuditEntry;

use DateTimeImmutable;
use ValorePay\Audit\Domain\AuditEntry\ActorType;
use ValorePay\Audit\Domain\AuditEntry\AuditAction;
use ValorePay\Audit\Domain\AuditEntry\AuditEntry;
use ValorePay\Audit\Domain\AuditEntry\AuditEntryRepositoryInterface;

final class RecordAuditEntryHandler
{
    public function __construct(private readonly AuditEntryRepositoryInterface $entries) {}

    public function handle(RecordAuditEntryCommand $command): void
    {
        $this->entries->append(new AuditEntry(
            null,
            ActorType::from($command->actorType),
            $command->actorId,
            AuditAction::from($command->action),
            $command->ipAddress,
            new DateTimeImmutable,
        ));
    }
}
