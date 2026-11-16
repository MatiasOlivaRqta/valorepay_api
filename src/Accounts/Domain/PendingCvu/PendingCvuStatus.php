<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\PendingCvu;

enum PendingCvuStatus: string
{
    case Pending = 'pending';
    case Failed = 'failed';
}
