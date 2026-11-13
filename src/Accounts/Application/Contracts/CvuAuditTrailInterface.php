<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

use ValorePay\Accounts\Domain\Cvu\Cvu;

interface CvuAuditTrailInterface
{
    public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void;
}
