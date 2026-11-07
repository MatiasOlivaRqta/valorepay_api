<?php

declare(strict_types=1);

namespace ValorePay\Audit\Application\RecordAuditEntry;

use DateTimeImmutable;
use ValorePay\Audit\Domain\AuditEntry\ActorType;
use ValorePay\Audit\Domain\AuditEntry\AuditAction;
use ValorePay\Audit\Domain\AuditEntry\AuditEntry;
use ValorePay\Audit\Domain\AuditEntry\AuditEntryRepositoryInterface;
use ValorePay\Audit\Domain\AuditEntry\AuditTarget;
use ValorePay\Audit\Domain\AuditEntry\TargetType;

final class RecordAuditEntryHandler
{
    public function __construct(private readonly AuditEntryRepositoryInterface $entries) {}

    public function handle(RecordAuditEntryCommand $command): void
    {
        $target = $command->targetType !== null && $command->targetId !== null
            ? new AuditTarget(TargetType::from($command->targetType), $command->targetId)
            : null;

        $this->entries->append(new AuditEntry(
            null,
            ActorType::from($command->actorType),
            $command->actorId,
            AuditAction::from($command->action),
            $command->ipAddress,
            new DateTimeImmutable,
            $target,
            $command->oldValues,
            $command->newValues,
        ));
    }
}
