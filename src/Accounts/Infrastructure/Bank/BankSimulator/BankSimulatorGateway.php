<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank\BankSimulator;

use Illuminate\Support\Facades\Log;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CreatedBankCvu;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

final class BankSimulatorGateway implements BankGatewayInterface
{
    private const ALIAS_TAKEN_STATUS = 409;

    private const ALIAS_TAKEN_CODE = 'ALIAS_ALREADY_TAKEN';

    private const CVU_ALREADY_CLOSED_STATUS = 409;

    private const CVU_ALREADY_CLOSED_CODE = 'CVU_ALREADY_CLOSED';

    public function __construct(
        private readonly BankSimulatorClient $client,
        private readonly Provider $provider,
    ) {}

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

    public function createCvu(NewCvu $newCvu): CreatedBankCvu
    {
        $response = $this->client->createCvu([
            'ownerName' => $newCvu->ownerName,
            'cuit' => $newCvu->cuit,
            'personType' => $newCvu->personType,
            'pspCode' => config('banks.psp_code'),
        ]);

        return new CreatedBankCvu(new CvuNumber($response['data']['cvu']), $this->provider);
    }

    public function assignAlias(Provider $provider, CvuNumber $cvu, Alias $alias): void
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

    public function closeCvu(Provider $provider, CvuNumber $cvu): void
    {
        $response = $this->client->closeCvu($cvu->value);

        if ($response->status() === self::CVU_ALREADY_CLOSED_STATUS && $response->json('code') === self::CVU_ALREADY_CLOSED_CODE) {
            return;
        }

        $response->throw();
    }
}
