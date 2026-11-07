<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerAuditTrailInterface
{
    public function recordCustomerCreated(string $adminId, string $ipAddress): void;

    public function recordCustomerActivated(string $customerId, string $ipAddress): void;

    public function recordVerificationEmailResent(string $adminId, string $ipAddress): void;

    public function recordVerificationEmailResendFailed(string $adminId, string $ipAddress): void;
}
