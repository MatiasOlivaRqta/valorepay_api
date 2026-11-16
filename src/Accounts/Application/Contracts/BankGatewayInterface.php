<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

interface BankGatewayInterface
{
    public function findCvuByCuit(string $cuit): ?ExistingBankCvu;

    public function createCvu(NewCvu $newCvu): CreatedBankCvu;

    public function isAliasTaken(Alias $alias): bool;

    public function assignAlias(Provider $provider, CvuNumber $cvu, Alias $alias): void;

    public function closeCvu(Provider $provider, CvuNumber $cvu): void;
}
