<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

enum CustomerType: string
{
    case Business = 'B';
    case Client = 'C';

    public function personType(): string
    {
        return match ($this) {
            self::Client => 'F',
            self::Business => 'J',
        };
    }
}
