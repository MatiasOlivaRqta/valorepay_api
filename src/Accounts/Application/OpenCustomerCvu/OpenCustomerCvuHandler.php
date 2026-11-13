<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\OpenCustomerCvu;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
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

    public function handle(OpenCustomerCvuCommand $command): void
    {
        if ($this->cvus->existsForCustomer($command->customerId)) {
            return;
        }

        $cvu = $this->openCvu($command);
        $this->assignAlias($cvu);
    }

    private function openCvu(OpenCustomerCvuCommand $command): Cvu
    {
        $number = $this->bank->createCvu($command->newCvu);
        $cvu = Cvu::open(CvuId::generate(), $command->customerId, Provider::A, $number);
        $this->cvus->save($cvu);

        return $cvu;
    }

    private function assignAlias(Cvu $cvu): void
    {
        for ($attempt = 1; $attempt <= self::MAX_ALIAS_ATTEMPTS; $attempt++) {
            $alias = Alias::generate();

            try {
                $this->bank->assignAlias($cvu->number(), $alias);
            } catch (AliasAlreadyTakenException $exception) {
                if ($attempt === self::MAX_ALIAS_ATTEMPTS) {
                    throw $exception;
                }

                continue;
            }

            $this->cvus->save($cvu->assignAlias($alias));

            return;
        }
    }
}
