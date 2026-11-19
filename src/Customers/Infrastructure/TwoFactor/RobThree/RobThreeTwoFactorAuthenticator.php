<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\TwoFactor\RobThree;

use RobThree\Auth\TwoFactorAuth;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorEnrollmentInterface;

final class RobThreeTwoFactorAuthenticator implements TwoFactorCodeVerifierInterface, TwoFactorEnrollmentInterface
{
    private readonly TwoFactorAuth $authenticator;

    public function __construct()
    {
        $this->authenticator = new TwoFactorAuth(new EndroidSvgQrCodeProvider, 'ValorePay');
    }

    public function generateSecret(): string
    {
        return $this->authenticator->createSecret();
    }

    public function qrCodeDataUri(string $secret, string $label): string
    {
        return $this->authenticator->getQRCodeImageAsDataUri($label, $secret);
    }

    public function verify(string $secret, string $code): bool
    {
        return $this->authenticator->verifyCode($secret, $code);
    }
}
