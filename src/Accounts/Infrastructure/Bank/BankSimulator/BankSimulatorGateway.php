<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank\BankSimulator;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;

final class BankSimulatorGateway implements BankGatewayInterface
{
    public function __construct(private readonly BankSimulatorClient $client) {}

    public function createCvu(NewCvu $newCvu): CvuNumber
    {
        $response = $this->client->createCvu([
            'ownerName' => $newCvu->ownerName,
            'cuit' => $newCvu->cuit,
            'personType' => $newCvu->personType,
            'pspCode' => config('banks.psp_code'),
        ]);

        return new CvuNumber($response['data']['cvu']);
    }

    public function assignAlias(CvuNumber $cvu, Alias $alias): void
    {
        $response = $this->client->assignAlias($cvu->value, $alias->value);

        if ($response->status() === 409 && $response->json('code') === 'ALIAS_ALREADY_TAKEN') {
            throw new AliasAlreadyTakenException;
        }

        $response->throw();
    }
}
