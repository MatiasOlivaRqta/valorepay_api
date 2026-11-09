<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Domain\Fee\Fee;

final class FakeFeeAuditTrail implements FeeAuditTrailInterface
{
    /** @var list<array{adminId: string, ipAddress: string, feeId: string}> */
    public array $recorded = [];

    /** @var list<array{adminId: string, ipAddress: string, before: array<string, mixed>, after: array<string, mixed>}> */
    public array $updates = [];

    /** @var list<array{adminId: string, ipAddress: string, before: array<string, mixed>, after: array<string, mixed>}> */
    public array $deactivations = [];

    public function recordFeeDeactivated(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->deactivations[] = [
            'adminId' => $adminId,
            'ipAddress' => $ipAddress,
            'before' => $before->auditSnapshot(),
            'after' => $after->auditSnapshot(),
        ];
    }

    /** @var list<array{adminId: string, ipAddress: string, before: array<string, mixed>, after: array<string, mixed>}> */
    public array $reactivations = [];

    public function recordFeeReactivated(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->reactivations[] = [
            'adminId' => $adminId,
            'ipAddress' => $ipAddress,
            'before' => $before->auditSnapshot(),
            'after' => $after->auditSnapshot(),
        ];
    }

    /** @var list<array{action: string, adminId: string, ipAddress: string, feeId: string, before: array<string, mixed>, after: array<string, mixed>}> */
    public array $customerDriven = [];

    public function recordFeeDeactivatedWithCustomer(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->recordCustomerDriven('deactivated', $adminId, $ipAddress, $before, $after);
    }

    public function recordFeeReactivatedWithCustomer(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->recordCustomerDriven('reactivated', $adminId, $ipAddress, $before, $after);
    }

    private function recordCustomerDriven(string $action, string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->customerDriven[] = [
            'action' => $action,
            'adminId' => $adminId,
            'ipAddress' => $ipAddress,
            'feeId' => $after->id()->value,
            'before' => $before->auditSnapshot(),
            'after' => $after->auditSnapshot(),
        ];
    }

    public function recordFeeCreated(string $adminId, string $ipAddress, Fee $fee): void
    {
        $this->recorded[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'feeId' => $fee->id()->value];
    }

    public function recordFeeUpdated(string $adminId, string $ipAddress, Fee $before, Fee $after): void
    {
        $this->updates[] = [
            'adminId' => $adminId,
            'ipAddress' => $ipAddress,
            'before' => $before->auditSnapshot(),
            'after' => $after->auditSnapshot(),
        ];
    }
}
