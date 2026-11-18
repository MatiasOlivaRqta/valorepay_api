<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

enum CustomerStatusFilter: string
{
    case Active = 'active';
    case Pending = 'pending';
    case Deactivated = 'deactivated';
}
