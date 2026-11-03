<?php

declare(strict_types=1);

use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\Email;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;

beforeEach(function (): void {
    $this->admin = new Admin(
        new AdminId('0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b'),
        new AdminProfile('Demo Admin', new Email('admin@valorepay.test')),
        'hashed-password',
    );
});

it('starts the linking with a pending secret, not yet enabled', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');

    expect($this->admin->pendingTwoFactorSecret())->toBe('JBSWY3DPEHPK3PXP')
        ->and($this->admin->isTwoFactorEnabled())->toBeFalse();
});

it('enables two-factor when the linking is confirmed', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');

    $this->admin->confirmTwoFactorLinking();

    expect($this->admin->isTwoFactorEnabled())->toBeTrue()
        ->and($this->admin->pendingTwoFactorSecret())->toBeNull();
});

it('refuses to confirm a linking that was not started', function (): void {
    $this->admin->confirmTwoFactorLinking();
})->throws(TwoFactorNotStartedException::class);

it('refuses to start a linking when two-factor is already enabled', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking();

    $this->admin->startTwoFactorLinking('KRSXG5CTMVRXEZLU');
})->throws(TwoFactorAlreadyEnabledException::class);

it('returns the linked secret to verify', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking();

    expect($this->admin->twoFactorSecretToVerify())->toBe('JBSWY3DPEHPK3PXP');
});

it('refuses to verify when two-factor is not enabled', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');

    $this->admin->twoFactorSecretToVerify();
})->throws(TwoFactorNotEnabledException::class);
