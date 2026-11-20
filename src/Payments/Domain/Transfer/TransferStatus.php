<?php

declare(strict_types=1);

namespace ValorePay\Payments\Domain\Transfer;

enum TransferStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
}
