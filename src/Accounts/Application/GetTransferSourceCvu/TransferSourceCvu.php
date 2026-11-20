<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\GetTransferSourceCvu;

final readonly class TransferSourceCvu
{
    public function __construct(public string $id, public string $number, public string $provider) {}
}
