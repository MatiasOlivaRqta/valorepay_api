<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
    case Other = 'other';
    case NotSpecified = 'not_specified';
}
