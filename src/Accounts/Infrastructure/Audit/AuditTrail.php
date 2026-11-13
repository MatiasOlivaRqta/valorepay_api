<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Audit;

use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;

final class AuditTrail implements CvuAuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    private const ACTION = 'cvu_opened';

    private const TARGET_TYPE = 'cvu';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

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
