<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CreatedBankCvu;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

final class FakeBankGateway implements BankGatewayInterface
{
    public const CVU = '0000123400123456789012';

    /** @var list<NewCvu> */
    public array $createdCvus = [];

    /** @var list<string> */
    public array $aliasAttempts = [];

    public int $createAttempts = 0;

    public int $takenAliases = 0;

    public bool $aliasTaken = false;

    public int $aliasLookupAttempts = 0;

    public ?\RuntimeException $aliasLookupFailure = null;

    public ?\RuntimeException $aliasFailure = null;

    public ?\RuntimeException $createFailure = null;

    public ?\RuntimeException $lookupFailure = null;

    public ?\RuntimeException $closeFailure = null;

    public int $closesBeforeFailure = 0;

    /** @var list<array{Provider, string}> */
    public array $closedCvus = [];

    /** @var array<string, ExistingBankCvu> */
    public array $existingCvus = [];

    public function __construct(private readonly Provider $provider = Provider::A) {}

    public function isAliasTaken(Alias $alias): bool
    {
        $this->aliasLookupAttempts++;

        if ($this->aliasLookupFailure !== null) {
            throw $this->aliasLookupFailure;
        }

        return $this->aliasTaken;
    }

    public function findCvuByCuit(string $cuit): ?ExistingBankCvu
    {
        if ($this->lookupFailure !== null) {
            throw $this->lookupFailure;
        }

        return $this->existingCvus[$cuit] ?? null;
    }

    public function createCvu(NewCvu $newCvu): CreatedBankCvu
    {
        $this->createAttempts++;

        if ($this->createFailure !== null) {
            throw $this->createFailure;
        }

        $this->createdCvus[] = $newCvu;

        return new CreatedBankCvu(new CvuNumber(self::CVU), $this->provider);
    }

    public function assignAlias(Provider $provider, CvuNumber $cvu, Alias $alias): void
    {
        $this->aliasAttempts[] = $alias->value;

        if ($this->aliasFailure !== null) {
            throw $this->aliasFailure;
        }

        if (count($this->aliasAttempts) <= $this->takenAliases) {
            throw new AliasAlreadyTakenException;
        }
    }

    public function closeCvu(Provider $provider, CvuNumber $cvu): void
    {
        if ($this->closeFailure !== null && count($this->closedCvus) >= $this->closesBeforeFailure) {
            throw $this->closeFailure;
        }

        $this->closedCvus[] = [$provider, $cvu->value];
    }
}
