<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface TwoFactorCodeVerifierInterface
{
    public function verify(string $secret, string $code): bool;
}
