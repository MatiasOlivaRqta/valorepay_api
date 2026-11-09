<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Domain\Fee\Fee;

final class FakeFeeAuditTrail implements FeeAuditTrailInterface
{
    /** @var list<array{adminId: string, ipAddress: string, feeId: string}> */
    public array $recorded = [];

    public function recordFeeCreated(string $adminId, string $ipAddress, Fee $fee): void
    {
        $this->recorded[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'feeId' => $fee->id()->value];
    }
}
