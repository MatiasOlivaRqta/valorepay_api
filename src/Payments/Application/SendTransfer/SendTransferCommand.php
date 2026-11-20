<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\SendTransfer;

final readonly class SendTransferCommand
{
    public function __construct(public string $customerId, public string $idempotencyKey, public TransferRequest $request) {}
}
