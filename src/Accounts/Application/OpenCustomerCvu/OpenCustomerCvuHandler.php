<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\OpenCustomerCvu;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\Provider;

final class OpenCustomerCvuHandler
{
    private const MAX_ALIAS_ATTEMPTS = 5;

    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly BankGatewayInterface $bank,
    ) {}

    public function handle(OpenCustomerCvuCommand $command): ?Cvu
    {
        if ($command->onlyFirst && $this->cvus->existsForCustomer($command->customerId)) {
            return null;
        }

        if ($command->onlyFirst) {
            try {
                $existing = $this->bank->findCvuByCuit($command->newCvu->cuit);
            } catch (BankRejectedException $exception) {
                if (! $command->toleratesLookupRejection) {
                    throw $exception;
                }

                $existing = null;
            }

            if ($existing !== null) {
                $cvu = Cvu::open(CvuId::generate(), $command->customerId, Provider::A, $existing->number);
                $this->cvus->save($cvu);

                if ($existing->alias !== null) {
                    $cvu = $cvu->assignAlias($existing->alias);
                    $this->cvus->save($cvu);

                    return $cvu;
                }

                return $this->assignAlias($cvu);
            }
        }

        if ($command->alias !== null && $this->bank->isAliasTaken($command->alias)) {
            throw new AliasAlreadyTakenException;
        }

        $cvu = $this->openCvu($command);

        return $command->alias === null
            ? $this->assignAlias($cvu)
            : $this->assignGivenAlias($cvu, $command->alias);
    }

    private function openCvu(OpenCustomerCvuCommand $command): Cvu
    {
        $created = $this->bank->createCvu($command->newCvu);
        $cvu = Cvu::open(CvuId::generate(), $command->customerId, $created->provider, $created->number);
        $this->cvus->save($cvu);

        return $cvu;
    }

    private function assignGivenAlias(Cvu $cvu, Alias $alias): Cvu
    {
        try {
            $this->bank->assignAlias($cvu->provider(), $cvu->number(), $alias);
        } catch (AliasAlreadyTakenException) {
            return $cvu;
        }

        $cvu = $cvu->assignAlias($alias);
        $this->cvus->save($cvu);

        return $cvu;
    }

    private function assignAlias(Cvu $cvu): Cvu
    {
        for ($attempt = 1; $attempt <= self::MAX_ALIAS_ATTEMPTS; $attempt++) {
            $alias = Alias::generate();

            try {
                $this->bank->assignAlias($cvu->provider(), $cvu->number(), $alias);
            } catch (AliasAlreadyTakenException $exception) {
                if ($attempt === self::MAX_ALIAS_ATTEMPTS) {
                    throw $exception;
                }

                continue;
            }

            $cvu = $cvu->assignAlias($alias);
            $this->cvus->save($cvu);

            return $cvu;
        }

        return $cvu;
    }
}
