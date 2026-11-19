<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface TwoFactorEnrollmentInterface
{
    public function generateSecret(): string;

    public function qrCodeDataUri(string $secret, string $label): string;
}
