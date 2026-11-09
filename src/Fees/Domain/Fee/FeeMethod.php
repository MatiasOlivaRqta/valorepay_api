<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

enum FeeMethod: string
{
    case Cvu = 'cvu';
    case Card = 'card';
    case Qr = 'qr';
}
