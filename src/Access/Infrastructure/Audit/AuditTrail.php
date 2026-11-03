<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Audit;

use ValorePay\Access\Application\Contracts\AuditedAction;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;

final class AuditTrail implements AuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

    public function record(string $adminId, AuditedAction $action, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(self::ACTOR_TYPE, $adminId, $action->value, $ipAddress));
    }
}
