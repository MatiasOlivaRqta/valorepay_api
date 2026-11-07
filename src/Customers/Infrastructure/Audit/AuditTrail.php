<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Audit;

use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;

final class AuditTrail implements CustomerAuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    private const CUSTOMER_ACTOR_TYPE = 'customer';

    private const ACTION = 'customer_created';

    private const CUSTOMER_ACTIVATED = 'customer_activated';

    private const VERIFICATION_EMAIL_RESENT = 'verification_email_resent';

    private const VERIFICATION_EMAIL_RESEND_FAILED = 'verification_email_resend_failed';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

    public function recordCustomerCreated(string $adminId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(self::ACTOR_TYPE, $adminId, self::ACTION, $ipAddress));
    }

    public function recordCustomerActivated(string $customerId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(self::CUSTOMER_ACTOR_TYPE, $customerId, self::CUSTOMER_ACTIVATED, $ipAddress));
    }

    public function recordVerificationEmailResent(string $adminId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(self::ACTOR_TYPE, $adminId, self::VERIFICATION_EMAIL_RESENT, $ipAddress));
    }

    public function recordVerificationEmailResendFailed(string $adminId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(self::ACTOR_TYPE, $adminId, self::VERIFICATION_EMAIL_RESEND_FAILED, $ipAddress));
    }
}
