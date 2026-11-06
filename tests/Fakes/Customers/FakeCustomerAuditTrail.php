<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;

final class FakeCustomerAuditTrail implements CustomerAuditTrailInterface
{
    /** @var list<array{adminId: string, ipAddress: string}> */
    public array $recorded = [];

    public function recordCustomerCreated(string $adminId, string $ipAddress): void
    {
        $this->recorded[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress];
    }
}
