<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Audit;

use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;
use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Domain\Fee\Fee;

final class AuditTrail implements FeeAuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    private const ACTION = 'fee_created';

    private const UPDATED_ACTION = 'fee_updated';

    private const DEACTIVATED_ACTION = 'fee_deactivated';

    private const REACTIVATED_ACTION = 'fee_reactivated';

    private const TARGET_TYPE = 'fee';

    private const DEACTIVATED_WITH_CUSTOMER_ACTION = 'fee_deactivated_with_customer';

    private const REACTIVATED_WITH_CUSTOMER_ACTION = 'fee_reactivated_with_customer';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

    public function recordFeeDeactivatedWithCustomer(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::DEACTIVATED_WITH_CUSTOMER_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $before->auditSnapshot(),
            newValues: $after->auditSnapshot(),
        ));
    }

    public function recordFeeReactivatedWithCustomer(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::REACTIVATED_WITH_CUSTOMER_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $before->auditSnapshot(),
            newValues: $after->auditSnapshot(),
        ));
    }

    public function recordFeeUpdated(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::UPDATED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $before->auditSnapshot(),
            newValues: $after->auditSnapshot(),
        ));
    }

    public function recordFeeDeactivated(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::DEACTIVATED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $before->auditSnapshot(),
            newValues: $after->auditSnapshot(),
        ));
    }

    public function recordFeeReactivated(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::REACTIVATED_ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $before->auditSnapshot(),
            newValues: $after->auditSnapshot(),
        ));
    }

    public function recordFeeCreated(string $adminId, string $ipAddress, Fee $fee): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $fee->id()->value,
            newValues: $fee->auditSnapshot(),
        ));
    }
}
