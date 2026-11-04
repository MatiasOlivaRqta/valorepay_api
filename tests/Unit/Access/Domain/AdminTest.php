<?php

declare(strict_types=1);

use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\Email;
use ValorePay\Access\Domain\Admin\Exceptions\RecoveryCodeNotFoundException;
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

    $this->admin->confirmTwoFactorLinking([]);

    expect($this->admin->isTwoFactorEnabled())->toBeTrue()
        ->and($this->admin->pendingTwoFactorSecret())->toBeNull();
});

it('refuses to confirm a linking that was not started', function (): void {
    $this->admin->confirmTwoFactorLinking([]);
})->throws(TwoFactorNotStartedException::class);

it('refuses to start a linking when two-factor is already enabled', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking([]);

    $this->admin->startTwoFactorLinking('KRSXG5CTMVRXEZLU');
})->throws(TwoFactorAlreadyEnabledException::class);

it('returns the linked secret to verify', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking([]);

    expect($this->admin->twoFactorSecretToVerify())->toBe('JBSWY3DPEHPK3PXP');
});

it('refuses to verify when two-factor is not enabled', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');

    $this->admin->twoFactorSecretToVerify();
})->throws(TwoFactorNotEnabledException::class);

it('creates unused recovery codes when the linking is confirmed', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');

    $this->admin->confirmTwoFactorLinking(['first-code-hash', 'second-code-hash']);

    expect($this->admin->unusedRecoveryCodeHashes())->toBe(['first-code-hash', 'second-code-hash']);
});

it('marks a recovery code as used when it is consumed', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking(['first-code-hash', 'second-code-hash']);
    $usedAt = new DateTimeImmutable('2026-11-04 10:00:00');

    $this->admin->consumeRecoveryCode('first-code-hash', $usedAt);

    expect($this->admin->unusedRecoveryCodeHashes())->toBe(['second-code-hash'])
        ->and($this->admin->recoveryCodes()[0]->usedAt)->toEqual($usedAt);
});

it('refuses to consume a recovery code that was already used', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking(['first-code-hash']);
    $this->admin->consumeRecoveryCode('first-code-hash', new DateTimeImmutable('2026-11-04 10:00:00'));

    $this->admin->consumeRecoveryCode('first-code-hash', new DateTimeImmutable('2026-11-04 11:00:00'));
})->throws(RecoveryCodeNotFoundException::class);

it('refuses to consume an unknown recovery code', function (): void {
    $this->admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $this->admin->confirmTwoFactorLinking(['first-code-hash']);

    $this->admin->consumeRecoveryCode('unknown-code-hash', new DateTimeImmutable('2026-11-04 10:00:00'));
})->throws(RecoveryCodeNotFoundException::class);
