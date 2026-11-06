<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerAuditTrailInterface
{
    public function recordCustomerCreated(string $adminId, string $ipAddress): void;
}
