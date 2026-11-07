<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface PasswordTokenGeneratorInterface
{
    public function generate(): string;
}
