<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;

final class FakeBankGateway implements BankGatewayInterface
{
    public const CVU = '0000123400123456789012';

    /** @var list<NewCvu> */
    public array $createdCvus = [];

    /** @var list<string> */
    public array $aliasAttempts = [];

    public int $takenAliases = 0;

    public bool $aliasTaken = false;

    public ?\RuntimeException $aliasFailure = null;

    public ?\RuntimeException $createFailure = null;

    /** @var array<string, ExistingBankCvu> */
    public array $existingCvus = [];

    public function isAliasTaken(Alias $alias): bool
    {
        return $this->aliasTaken;
    }

    public function findCvuByCuit(string $cuit): ?ExistingBankCvu
    {
        return $this->existingCvus[$cuit] ?? null;
    }

    public function createCvu(NewCvu $newCvu): CvuNumber
    {
        if ($this->createFailure !== null) {
            throw $this->createFailure;
        }

        $this->createdCvus[] = $newCvu;

        return new CvuNumber(self::CVU);
    }

    public function assignAlias(CvuNumber $cvu, Alias $alias): void
    {
        $this->aliasAttempts[] = $alias->value;

        if ($this->aliasFailure !== null) {
            throw $this->aliasFailure;
        }

        if (count($this->aliasAttempts) <= $this->takenAliases) {
            throw new AliasAlreadyTakenException;
        }
    }
}
