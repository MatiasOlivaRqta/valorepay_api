<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;

interface BankGatewayInterface
{
    public function findCvuByCuit(string $cuit): ?ExistingBankCvu;

    public function createCvu(NewCvu $newCvu): CvuNumber;

    public function isAliasTaken(Alias $alias): bool;

    public function assignAlias(CvuNumber $cvu, Alias $alias): void;
}
