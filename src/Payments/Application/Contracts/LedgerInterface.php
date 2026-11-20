<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

interface LedgerInterface
{
    public function record(TransferLedgerRecord $record): void;
}
