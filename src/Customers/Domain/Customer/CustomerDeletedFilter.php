<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

enum CustomerDeletedFilter: string
{
    case Without = 'without';
    case Only = 'only';
    case With = 'with';
}
