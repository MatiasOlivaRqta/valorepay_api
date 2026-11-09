<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\Contracts;

use ValorePay\Fees\Domain\Fee\Fee;

interface FeeAuditTrailInterface
{
    public function recordFeeCreated(string $adminId, string $ipAddress, Fee $fee): void;

    public function recordFeeUpdated(string $adminId, string $ipAddress, Fee $before, Fee $after): void;

    public function recordFeeDeactivated(string $adminId, string $ipAddress, Fee $before, Fee $after): void;

    public function recordFeeReactivated(string $adminId, string $ipAddress, Fee $before, Fee $after): void;

    public function recordFeeDeactivatedWithCustomer(string $adminId, string $ipAddress, Fee $before, Fee $after): void;

    public function recordFeeReactivatedWithCustomer(string $adminId, string $ipAddress, Fee $before, Fee $after): void;
}
