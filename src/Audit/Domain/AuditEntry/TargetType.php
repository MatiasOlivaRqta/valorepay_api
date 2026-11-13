<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

enum TargetType: string
{
    case Customer = 'customer';
    case Fee = 'fee';
    case Cvu = 'cvu';
}
