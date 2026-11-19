<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorEnrollmentInterface;

final class FakeTwoFactorAuthenticator implements TwoFactorCodeVerifierInterface, TwoFactorEnrollmentInterface
{
    public const SECRET = 'JBSWY3DPEHPK3PXP';

    public const VALID_CODE = '123456';

    public function generateSecret(): string
    {
        return self::SECRET;
    }

    public function qrCodeDataUri(string $secret, string $label): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($label.':'.$secret);
    }

    public function verify(string $secret, string $code): bool
    {
        return $secret === self::SECRET && $code === self::VALID_CODE;
    }
}
