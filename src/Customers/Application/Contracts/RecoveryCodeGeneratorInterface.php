<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface RecoveryCodeGeneratorInterface
{
    public function generate(): string;
}
