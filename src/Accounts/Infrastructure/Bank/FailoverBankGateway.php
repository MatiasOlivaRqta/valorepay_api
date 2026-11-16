<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CreatedBankCvu;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

final class FailoverBankGateway implements BankGatewayInterface
{
    /** @param array<string, BankGatewayInterface> $banks */
    public function __construct(
        private readonly array $banks,
        private readonly CircuitBreaker $breaker,
    ) {}

    public function createCvu(NewCvu $newCvu): CreatedBankCvu
    {
        foreach ($this->banks as $name => $bank) {
            if ($this->breaker->isOpen($name)) {
                continue;
            }

            try {
                $created = $bank->createCvu($newCvu);
            } catch (BankRejectedException) {
                $this->breaker->recordFailure($name);

                continue;
            }

            $this->breaker->recordSuccess($name);

            return $created;
        }

        throw new BankRejectedException;
    }

    public function assignAlias(Provider $provider, CvuNumber $cvu, Alias $alias): void
    {
        $this->banks[$provider->value]->assignAlias($provider, $cvu, $alias);
    }

    public function isAliasTaken(Alias $alias): bool
    {
        foreach ($this->banks as $name => $bank) {
            if (! $this->breaker->isOpen($name)) {
                return $bank->isAliasTaken($alias);
            }
        }

        throw new BankRejectedException;
    }

    public function closeCvu(Provider $provider, CvuNumber $cvu): void
    {
        $this->banks[$provider->value]->closeCvu($provider, $cvu);
    }

    public function findCvuByCuit(string $cuit): ?ExistingBankCvu
    {
        return $this->banks[Provider::A->value]->findCvuByCuit($cuit);
    }
}
