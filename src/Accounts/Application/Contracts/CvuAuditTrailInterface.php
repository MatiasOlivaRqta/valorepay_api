<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;

interface CvuAuditTrailInterface
{
    public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void;

    public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void;

    public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void;

    public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void;

    public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void;
}
