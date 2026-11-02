<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor;

interface TwoFactorCodeVerifier
{
    public function verify(string $secret, string $code): bool;
}
