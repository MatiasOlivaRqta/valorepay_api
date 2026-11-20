<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

interface TransferBankGatewayInterface
{
    public function findAccount(string $provider, string $destination): BankAccount;

    public function send(OutgoingTransfer $transfer): string;
}
