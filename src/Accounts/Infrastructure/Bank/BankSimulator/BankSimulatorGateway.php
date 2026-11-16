<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank\BankSimulator;

use Illuminate\Support\Facades\Log;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;

final class BankSimulatorGateway implements BankGatewayInterface
{
    private const ALIAS_TAKEN_STATUS = 409;

    private const ALIAS_TAKEN_CODE = 'ALIAS_ALREADY_TAKEN';

    public function __construct(private readonly BankSimulatorClient $client) {}

    public function findCvuByCuit(string $cuit): ?ExistingBankCvu
    {
        $response = $this->client->findCvusByCuit($cuit);
        $existing = $response['data'][0] ?? null;

        if ($existing === null) {
            return null;
        }

        return new ExistingBankCvu(
            new CvuNumber($existing['cvu']),
            $existing['alias'] === null ? null : new Alias($existing['alias']),
        );
    }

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

        if ($response->status() === self::ALIAS_TAKEN_STATUS && $response->json('code') === self::ALIAS_TAKEN_CODE) {
            Log::warning('CVU alias is already taken.', ['alias' => $alias->value]);

            throw new AliasAlreadyTakenException;
        }

        $response->throw();
    }

    public function isAliasTaken(Alias $alias): bool
    {
        return $this->client->isAliasTaken($alias->value);
    }
}
