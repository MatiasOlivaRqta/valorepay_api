<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\DeactivateCustomer;

enum CvuFate: string
{
    case ReceiveOnly = 'receive_only';
    case Close = 'close';
}
