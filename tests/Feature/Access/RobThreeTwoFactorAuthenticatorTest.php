<?php

declare(strict_types=1);

use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorEnrollmentInterface;

it('builds an SVG QR code data URI for a new base32 secret', function (): void {
    $enrollment = app(TwoFactorEnrollmentInterface::class);

    $secret = $enrollment->generateSecret();
    $dataUri = $enrollment->qrCodeDataUri($secret, 'admin@valorepay.test');

    expect($secret)->toMatch('/^[A-Z2-7]{16,}$/')
        ->and($dataUri)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr($dataUri, strlen('data:image/svg+xml;base64,')), true))->toContain('<svg');
});

it('verifies a code generated for the secret and rejects another one', function (): void {
    $verifier = app(TwoFactorCodeVerifierInterface::class);
    $currentTimeStep = intdiv(time(), 30);

    expect($verifier->verify('JBSWY3DPEHPK3PXP', totpCodeForDemoSecret($currentTimeStep)))->toBeTrue()
        ->and($verifier->verify('JBSWY3DPEHPK3PXP', totpCodeForDemoSecret($currentTimeStep - 20)))->toBeFalse();
});
