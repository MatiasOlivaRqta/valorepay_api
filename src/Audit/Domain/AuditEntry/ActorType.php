<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

enum ActorType: string
{
    case Admin = 'admin';
    case Customer = 'customer';
}
