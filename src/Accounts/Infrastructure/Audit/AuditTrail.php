<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Audit;

use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;

final class AuditTrail implements CvuAuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    private const ACTION = 'cvu_opened';

    private const ALIAS_CHANGED_ACTION = 'cvu_alias_changed';

    private const DEACTIVATED_ACTION = 'cvu_deactivated';

    private const REACTIVATED_ACTION = 'cvu_reactivated';

    private const CLOSED_ACTION = 'cvu_closed';

    private const ACTIVE_KEY = 'active';

    private const ALIAS_KEY = 'alias';

    private const TARGET_TYPE = 'cvu';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

    public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::DEACTIVATED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $cvu->id()->value,
            oldValues: [self::ACTIVE_KEY => true],
            newValues: [self::ACTIVE_KEY => false],
        ));
    }

    public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::REACTIVATED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $cvu->id()->value,
            oldValues: [self::ACTIVE_KEY => false],
            newValues: [self::ACTIVE_KEY => true],
        ));
    }

    public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::CLOSED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $cvu->id()->value,
            oldValues: ['closed_at' => null],
            newValues: [self::ACTIVE_KEY => false, 'closed_at' => $cvu->closedAt()?->format(\DateTimeImmutable::ATOM)],
        ));
    }

    public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::ALIAS_CHANGED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $cvu->id()->value,
            oldValues: [self::ALIAS_KEY => $previous?->value],
            newValues: [self::ALIAS_KEY => $cvu->alias()?->value],
        ));
    }

    public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $cvu->id()->value,
            newValues: [
                'customer_id' => $cvu->customerId(),
                'cvu' => $cvu->number()->value,
                'alias' => $cvu->alias()?->value,
                'provider' => $cvu->provider()->value,
            ],
        ));
    }
}
