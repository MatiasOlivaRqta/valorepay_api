<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\RecoveryCodeNotFoundException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorNotStartedException;

function twoFactorCustomer(
    bool $active = true,
    ?string $passwordHash = 'hashed:secret-password',
    ?string $twoFactorSecret = null,
    ?string $pendingTwoFactorSecret = null,
): Customer {
    return new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(
            type: CustomerType::Business,
            nick: 'Acme',
            firstName: null,
            lastName: null,
            dob: null,
            gender: null,
            isPep: false,
        ),
        active: $active,
        transfer: $active,
        deletedAt: null,
        passwordHash: $passwordHash,
        twoFactorSecret: $twoFactorSecret,
        pendingTwoFactorSecret: $pendingTwoFactorSecret,
    );
}

it('lets an active customer with a password log in', function (): void {
    expect(twoFactorCustomer()->canLogIn())->toBeTrue();
});

it('does not let an inactive customer log in', function (): void {
    expect(twoFactorCustomer(active: false)->canLogIn())->toBeFalse();
});

it('does not let a customer without a password log in', function (): void {
    expect(twoFactorCustomer(passwordHash: null)->canLogIn())->toBeFalse();
});

it('starts the linking with a pending secret and keeps two-factor disabled', function (): void {
    $customer = twoFactorCustomer()->startTwoFactorLinking('JBSWY3DPEHPK3PXP');

    expect($customer->pendingTwoFactorSecretToConfirm())->toBe('JBSWY3DPEHPK3PXP')
        ->and($customer->isTwoFactorEnabled())->toBeFalse();
});

it('enables two-factor when the linking is confirmed', function (): void {
    $customer = twoFactorCustomer(pendingTwoFactorSecret: 'JBSWY3DPEHPK3PXP')->confirmTwoFactorLinking([]);

    expect($customer->isTwoFactorEnabled())->toBeTrue()
        ->and($customer->twoFactorSecret())->toBe('JBSWY3DPEHPK3PXP')
        ->and($customer->pendingTwoFactorSecret())->toBeNull();
});

it('rejects starting the linking when two-factor is already enabled', function (): void {
    twoFactorCustomer(twoFactorSecret: 'JBSWY3DPEHPK3PXP')->startTwoFactorLinking('KRSXG5CTMVRXEZLU');
})->throws(TwoFactorAlreadyEnabledException::class);

it('rejects confirming the linking when it was not started', function (): void {
    twoFactorCustomer()->confirmTwoFactorLinking([]);
})->throws(TwoFactorNotStartedException::class);

it('returns the linked secret to verify a login code', function (): void {
    expect(twoFactorCustomer(twoFactorSecret: 'JBSWY3DPEHPK3PXP')->twoFactorSecretToVerify())->toBe('JBSWY3DPEHPK3PXP');
});

it('rejects verifying a login code when two-factor is not enabled', function (): void {
    twoFactorCustomer()->twoFactorSecretToVerify();
})->throws(TwoFactorNotEnabledException::class);

it('stores the recovery codes when the linking is confirmed', function (): void {
    $customer = twoFactorCustomer(pendingTwoFactorSecret: 'JBSWY3DPEHPK3PXP')
        ->confirmTwoFactorLinking(['hashed:abcde-12345', 'hashed:fghij-67890']);

    expect($customer->unusedRecoveryCodeHashes())->toBe(['hashed:abcde-12345', 'hashed:fghij-67890']);
});

it('marks a recovery code as used when it is consumed', function (): void {
    $customer = twoFactorCustomer(pendingTwoFactorSecret: 'JBSWY3DPEHPK3PXP')
        ->confirmTwoFactorLinking(['hashed:abcde-12345', 'hashed:fghij-67890'])
        ->consumeRecoveryCode('hashed:abcde-12345', new DateTimeImmutable('2026-11-19 10:00:00'));

    expect($customer->unusedRecoveryCodeHashes())->toBe(['hashed:fghij-67890']);
});

it('rejects consuming a recovery code that was already used', function (): void {
    $customer = twoFactorCustomer(pendingTwoFactorSecret: 'JBSWY3DPEHPK3PXP')
        ->confirmTwoFactorLinking(['hashed:abcde-12345'])
        ->consumeRecoveryCode('hashed:abcde-12345', new DateTimeImmutable('2026-11-19 10:00:00'));

    expect(fn () => $customer->consumeRecoveryCode('hashed:abcde-12345', new DateTimeImmutable('2026-11-19 10:05:00')))
        ->toThrow(RecoveryCodeNotFoundException::class);
});
