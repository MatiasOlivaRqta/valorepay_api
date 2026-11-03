<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

interface TwoFactorCodeVerifierInterface
{
    public function verify(string $secret, string $code): bool;
}
