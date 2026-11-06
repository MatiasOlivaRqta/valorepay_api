<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Audit;

use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;

final class AuditTrail implements CustomerAuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    private const ACTION = 'customer_created';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

    public function recordCustomerCreated(string $adminId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(self::ACTOR_TYPE, $adminId, self::ACTION, $ipAddress));
    }
}
