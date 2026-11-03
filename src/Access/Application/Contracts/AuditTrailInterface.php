<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

interface AuditTrailInterface
{
    public function record(string $adminId, AuditedAction $action, string $ipAddress): void;
}
