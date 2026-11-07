<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;

final class FakeCustomerAuditTrail implements CustomerAuditTrailInterface
{
    /** @var list<array{adminId: string, ipAddress: string}> */
    public array $recorded = [];

    /** @var list<array{adminId: string, ipAddress: string}> */
    public array $resent = [];

    /** @var list<array{adminId: string, ipAddress: string}> */
    public array $resendFailed = [];

    /** @var list<array{customerId: string, ipAddress: string}> */
    public array $activated = [];

    public function recordCustomerActivated(string $customerId, string $ipAddress): void
    {
        $this->activated[] = ['customerId' => $customerId, 'ipAddress' => $ipAddress];
    }

    public function recordCustomerCreated(string $adminId, string $ipAddress): void
    {
        $this->recorded[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress];
    }

    public function recordVerificationEmailResent(string $adminId, string $ipAddress): void
    {
        $this->resent[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress];
    }

    public function recordVerificationEmailResendFailed(string $adminId, string $ipAddress): void
    {
        $this->resendFailed[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress];
    }
}
