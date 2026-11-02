<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking;

interface TwoFactorEnrollment
{
    public function generateSecret(): string;

    public function qrCodeDataUri(string $secret, string $label): string;
}
