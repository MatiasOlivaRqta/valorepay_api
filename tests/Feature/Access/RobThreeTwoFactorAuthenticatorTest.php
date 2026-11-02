<?php

declare(strict_types=1);

use ValorePay\Access\Application\TwoFactor\ConfirmTwoFactorLinking\TwoFactorCodeVerifier;
use ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking\TwoFactorEnrollment;

// Raw key of the base32 secret JBSWY3DPEHPK3PXP, so the expected code is computed without the adapter (RFC 6238).
function totpCodeForDemoSecret(int $timeStep): string
{
    $hmac = hash_hmac('sha1', pack('J', $timeStep), "Hello!\xDE\xAD\xBE\xEF", true);
    $offset = ord($hmac[19]) & 0x0F;
    $value = unpack('N', substr($hmac, $offset, 4))[1] & 0x7FFFFFFF;

    return str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT);
}

it('builds an SVG QR code data URI for a new base32 secret', function (): void {
    $enrollment = app(TwoFactorEnrollment::class);

    $secret = $enrollment->generateSecret();
    $dataUri = $enrollment->qrCodeDataUri($secret, 'admin@valorepay.test');

    expect($secret)->toMatch('/^[A-Z2-7]{16,}$/')
        ->and($dataUri)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr($dataUri, strlen('data:image/svg+xml;base64,')), true))->toContain('<svg');
});

it('verifies a code generated for the secret and rejects another one', function (): void {
    $verifier = app(TwoFactorCodeVerifier::class);
    $currentTimeStep = intdiv(time(), 30);

    expect($verifier->verify('JBSWY3DPEHPK3PXP', totpCodeForDemoSecret($currentTimeStep)))->toBeTrue()
        ->and($verifier->verify('JBSWY3DPEHPK3PXP', totpCodeForDemoSecret($currentTimeStep - 20)))->toBeFalse();
});
