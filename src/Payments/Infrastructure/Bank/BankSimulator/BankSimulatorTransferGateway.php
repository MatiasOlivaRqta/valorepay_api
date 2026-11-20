<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Bank\BankSimulator;

use ValorePay\Payments\Application\Contracts\BankAccount;
use ValorePay\Payments\Application\Contracts\OutgoingTransfer;
use ValorePay\Payments\Application\Contracts\TransferBankGatewayInterface;

final class BankSimulatorTransferGateway implements TransferBankGatewayInterface
{
    public function __construct(private readonly BankSimulatorTransferClient $client) {}

    public function findAccount(string $provider, string $destination): BankAccount
    {
        return BankSimulatorTransferMapper::account($this->client->findAccount($provider, $destination));
    }

    public function send(OutgoingTransfer $transfer): string
    {
        return BankSimulatorTransferMapper::transferId($this->client->send($transfer));
    }
}
