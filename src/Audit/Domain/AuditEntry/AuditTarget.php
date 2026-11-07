<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

final readonly class AuditTarget
{
    public function __construct(public TargetType $type, public string $id) {}
}
