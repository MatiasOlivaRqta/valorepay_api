<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank;

use Closure;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CreatedBankCvu;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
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
        return $this->tryBanks(function (BankGatewayInterface $bank) use ($newCvu): ?CreatedBankCvu {
            try {
                return $bank->createCvu($newCvu);
            } catch (BankRejectedException) {
                return null;
            }
        });
    }

    public function assignAlias(Provider $provider, CvuNumber $cvu, Alias $alias): void
    {
        $this->banks[$provider->value]->assignAlias($provider, $cvu, $alias);
    }

    public function isAliasTaken(Alias $alias): bool
    {
        return $this->tryBanks(function (BankGatewayInterface $bank) use ($alias): ?bool {
            try {
                return $bank->isAliasTaken($alias);
            } catch (BankRejectedException|BankUnavailableException) {
                return null;
            }
        });
    }

    public function closeCvu(Provider $provider, CvuNumber $cvu): void
    {
        $this->banks[$provider->value]->closeCvu($provider, $cvu);
    }

    public function findCvuByCuit(string $cuit): ?ExistingBankCvu
    {
        return $this->banks[Provider::A->value]->findCvuByCuit($cuit);
    }

    /**
     * @template T of CreatedBankCvu|bool
     *
     * @param  Closure(BankGatewayInterface): (T|null)  $attempt
     * @return T
     */
    private function tryBanks(Closure $attempt): CreatedBankCvu|bool
    {
        foreach ($this->banks as $name => $bank) {
            if ($this->breaker->isOpen($name)) {
                continue;
            }

            $result = $attempt($bank);

            if ($result === null) {
                $this->breaker->recordFailure($name);

                continue;
            }

            $this->breaker->recordSuccess($name);

            return $result;
        }

        throw new BankRejectedException;
    }
}
