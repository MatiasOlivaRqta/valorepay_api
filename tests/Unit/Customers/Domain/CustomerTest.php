<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerAlreadyDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotActiveException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotPendingException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerPendingActivationException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerUnderageException;
use ValorePay\Customers\Domain\Customer\Exceptions\EmailConfirmationTokenExpiredException;
use ValorePay\Customers\Domain\Customer\Exceptions\PasswordAlreadySetException;
use ValorePay\Customers\Domain\Customer\Exceptions\PasswordTokenExpiredException;
use ValorePay\Customers\Domain\Customer\Exceptions\VerificationEmailCooldownException;
use ValorePay\Customers\Domain\Customer\Gender;

function pendingCustomerLastEmailedAt(string $sentAt): Customer
{
    return new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: false,
        transfer: false,
        deletedAt: null,
        verificationEmailSentAt: new DateTimeImmutable($sentAt),
    );
}

it('rejects resending the verification email within one minute of the last send', function (): void {
    pendingCustomerLastEmailedAt('2026-11-07 12:00:00')
        ->assertCanResendVerificationEmail(new DateTimeImmutable('2026-11-07 12:00:59'));
})->throws(VerificationEmailCooldownException::class);

it('allows resending the verification email one minute after the last send', function (): void {
    pendingCustomerLastEmailedAt('2026-11-07 12:00:00')
        ->assertCanResendVerificationEmail(new DateTimeImmutable('2026-11-07 12:01:00'));

    expect(true)->toBeTrue();
});

function businessProfile(): CustomerProfile
{
    return new CustomerProfile(
        type: CustomerType::Business,
        nick: 'Acme',
        firstName: null,
        lastName: null,
        dob: null,
        gender: null,
        isPep: false,
    );
}

it('rejects resending the verification email to an active customer', function (): void {
    $customer = new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: true,
        transfer: false,
        deletedAt: null,
    );

    $customer->assertCanResendVerificationEmail(new DateTimeImmutable('2026-11-07 12:00:00'));
})->throws(CustomerNotPendingException::class);

it('rejects resending the verification email to a deleted customer', function (): void {
    $customer = new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: false,
        transfer: false,
        deletedAt: new DateTimeImmutable('2026-11-01 09:00:00'),
    );

    $customer->assertCanResendVerificationEmail(new DateTimeImmutable('2026-11-07 12:00:00'));
})->throws(CustomerNotPendingException::class);

it('registers an inactive customer with transfers disabled', function (): void {
    $profile = new CustomerProfile(
        type: CustomerType::Business,
        nick: 'Acme',
        firstName: null,
        lastName: null,
        dob: null,
        gender: null,
        isPep: false,
    );

    $customer = Customer::register(
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        'acme@valorepay.test',
        $profile,
    );

    expect($customer->id()->value)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->and($customer->email())->toBe('acme@valorepay.test')
        ->and($customer->profile())->toBe($profile)
        ->and($customer->active())->toBeFalse()
        ->and($customer->transfer())->toBeFalse()
        ->and($customer->deletedAt())->toBeNull();
});

it('activates a pending customer, enables its transfers and marks its email as verified', function (): void {
    $customer = Customer::register(
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        'acme@valorepay.test',
        businessProfile(),
    );

    $activated = $customer->activate(new DateTimeImmutable('2026-11-07 12:00:00'));

    expect($activated->active())->toBeTrue()
        ->and($activated->transfer())->toBeTrue()
        ->and($activated->emailVerifiedAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'));
});

it('rejects activating a customer that is not pending', function (bool $active, ?string $deletedAt): void {
    $customer = new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: $active,
        transfer: false,
        deletedAt: $deletedAt !== null ? new DateTimeImmutable($deletedAt) : null,
    );

    $customer->activate(new DateTimeImmutable('2026-11-07 12:00:00'));
})->with([
    'active customer' => [true, null],
    'deleted customer' => [false, '2026-11-01 09:00:00'],
])->throws(CustomerNotPendingException::class);

function activeCustomer(?string $passwordHash = null, ?string $tokenHash = null, ?string $tokenExpiresAt = null): Customer
{
    return new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: true,
        transfer: true,
        deletedAt: null,
        passwordHash: $passwordHash,
        passwordTokenHash: $tokenHash,
        passwordTokenExpiresAt: $tokenExpiresAt !== null ? new DateTimeImmutable($tokenExpiresAt) : null,
    );
}

it('issues a password token that expires in 10 minutes for an active customer without a password', function (): void {
    $customer = activeCustomer()->issuePasswordToken('token-hash', new DateTimeImmutable('2026-11-07 12:00:00'));

    expect($customer->passwordTokenHash())->toBe('token-hash')
        ->and($customer->passwordTokenExpiresAt())->toEqual(new DateTimeImmutable('2026-11-07 12:10:00'))
        ->and($customer->canReceivePasswordLink())->toBeTrue();
});

it('rejects issuing a password token for a pending customer', function (): void {
    Customer::register(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), 'acme@valorepay.test', businessProfile())
        ->issuePasswordToken('token-hash', new DateTimeImmutable('2026-11-07 12:00:00'));
})->throws(CustomerNotActiveException::class);

it('rejects issuing a password token for a customer that already has a password', function (): void {
    $customer = activeCustomer(passwordHash: 'password-hash');

    expect($customer->canReceivePasswordLink())->toBeFalse();

    $customer->issuePasswordToken('token-hash', new DateTimeImmutable('2026-11-07 12:00:00'));
})->throws(PasswordAlreadySetException::class);

it('sets the password and clears the token', function (): void {
    $customer = activeCustomer(tokenHash: 'token-hash', tokenExpiresAt: '2026-11-07 12:10:00')
        ->setPassword('password-hash', new DateTimeImmutable('2026-11-07 12:09:59'));

    expect($customer->passwordHash())->toBe('password-hash')
        ->and($customer->passwordTokenHash())->toBeNull()
        ->and($customer->passwordTokenExpiresAt())->toBeNull()
        ->and($customer->canReceivePasswordLink())->toBeFalse();
});

it('rejects setting the password with an expired token', function (string $now): void {
    activeCustomer(tokenHash: 'token-hash', tokenExpiresAt: '2026-11-07 12:10:00')
        ->setPassword('password-hash', new DateTimeImmutable($now));
})->with(['at the expiry' => '2026-11-07 12:10:00', 'after the expiry' => '2026-11-07 12:11:00'])
    ->throws(PasswordTokenExpiredException::class);

it('rejects setting the password for a customer that is no longer active', function (bool $active, ?string $deletedAt): void {
    $customer = new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: $active,
        transfer: $active,
        deletedAt: $deletedAt !== null ? new DateTimeImmutable($deletedAt) : null,
        passwordTokenHash: 'token-hash',
        passwordTokenExpiresAt: new DateTimeImmutable('2026-11-07 12:10:00'),
    );

    $customer->setPassword('password-hash', new DateTimeImmutable('2026-11-07 12:05:00'));
})->with([
    'inactive customer' => [false, null],
    'deleted customer' => [true, '2026-11-07 12:01:00'],
])->throws(CustomerNotActiveException::class);

it('exposes only non-sensitive fields in the audit snapshot', function (): void {
    $customer = Customer::register(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), 'acme@valorepay.test', businessProfile());

    expect($customer->auditSnapshot())->toBe([
        'type' => 'B',
        'email' => 'acme@valorepay.test',
        'active' => false,
        'transfer' => false,
    ]);
});

it('deactivates a customer by setting the deletion date and turning off active and transfer', function (): void {
    $customer = activeCustomer()->deactivate(new DateTimeImmutable('2026-11-07 12:00:00'));

    expect($customer->deletedAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->and($customer->active())->toBeFalse()
        ->and($customer->transfer())->toBeFalse();
});

it('rejects deactivating a customer that is already deactivated', function (): void {
    activeCustomer()
        ->deactivate(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->deactivate(new DateTimeImmutable('2026-11-07 12:05:00'));
})->throws(CustomerAlreadyDeactivatedException::class);

it('throws CustomerPendingActivationException when deactivating a customer who was never activated', function (): void {
    Customer::register(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), 'acme@valorepay.test', businessProfile())
        ->deactivate(new DateTimeImmutable('2026-11-07 12:00:00'));
})->throws(CustomerPendingActivationException::class);

it('reactivates a deactivated customer by clearing the deletion date and turning on active and transfer', function (): void {
    $customer = activeCustomer()
        ->deactivate(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->reactivate();

    expect($customer->deletedAt())->toBeNull()
        ->and($customer->active())->toBeTrue()
        ->and($customer->transfer())->toBeTrue()
        ->and($customer->email())->toBe('acme@valorepay.test');
});

it('rejects reactivating a customer that is not deactivated', function (): void {
    activeCustomer()->reactivate();
})->throws(CustomerNotDeactivatedException::class);

function verifiedCustomer(): Customer
{
    return new Customer(
        id: new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        email: 'acme@valorepay.test',
        profile: businessProfile(),
        active: true,
        transfer: true,
        deletedAt: null,
        emailVerifiedAt: new DateTimeImmutable('2026-11-01 09:00:00'),
    );
}

it('updates the email and the profile of a customer', function (): void {
    $profile = new CustomerProfile(CustomerType::Business, 'Acme Corp', null, null, null, null, false);

    $customer = verifiedCustomer()->update('corp@valorepay.test', $profile, new DateTimeImmutable('2026-11-08'));

    expect($customer->email())->toBe('corp@valorepay.test')
        ->and($customer->profile()->nick)->toBe('Acme Corp')
        ->and($customer->active())->toBeTrue()
        ->and($customer->transfer())->toBeTrue();
});

it('clears the email verification when the email changes', function (): void {
    $customer = verifiedCustomer()->update('corp@valorepay.test', businessProfile(), new DateTimeImmutable('2026-11-08'));

    expect($customer->emailVerifiedAt())->toBeNull();
});

it('keeps the email verification when the email does not change', function (): void {
    $customer = verifiedCustomer()->update('acme@valorepay.test', businessProfile(), new DateTimeImmutable('2026-11-08'));

    expect($customer->emailVerifiedAt())->toEqual(new DateTimeImmutable('2026-11-01 09:00:00'));
});

it('rejects updating a deleted customer', function (): void {
    verifiedCustomer()
        ->deactivate(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->update('corp@valorepay.test', businessProfile(), new DateTimeImmutable('2026-11-08'));
})->throws(CustomerAlreadyDeactivatedException::class);

it('rejects updating a customer to an underage type C profile without changing it', function (): void {
    $customer = verifiedCustomer();
    $minor = new CustomerProfile(CustomerType::Client, null, 'Alex', 'Garcia', new DateTimeImmutable('2008-11-09'), Gender::NotSpecified, false);

    expect(fn () => $customer->update('alex@valorepay.test', $minor, new DateTimeImmutable('2026-11-08')))
        ->toThrow(CustomerUnderageException::class)
        ->and($customer->email())->toBe('acme@valorepay.test')
        ->and($customer->profile()->type)->toBe(CustomerType::Business);
});

it('issues an email confirmation token that expires in 10 minutes', function (): void {
    $customer = verifiedCustomer()
        ->update('corp@valorepay.test', businessProfile(), new DateTimeImmutable('2026-11-08'))
        ->issueEmailConfirmationToken('token-hash', new DateTimeImmutable('2026-11-08 12:00:00'));

    expect($customer->emailConfirmationTokenHash())->toBe('token-hash')
        ->and($customer->emailConfirmationTokenExpiresAt())->toEqual(new DateTimeImmutable('2026-11-08 12:10:00'))
        ->and($customer->emailVerifiedAt())->toBeNull();
});

function customerWaitingEmailConfirmation(): Customer
{
    return verifiedCustomer()
        ->update('corp@valorepay.test', businessProfile(), new DateTimeImmutable('2026-11-08'))
        ->issueEmailConfirmationToken('token-hash', new DateTimeImmutable('2026-11-08 12:00:00'));
}

it('confirms the email within the time limit and clears the token', function (): void {
    $customer = customerWaitingEmailConfirmation()->confirmEmail(new DateTimeImmutable('2026-11-08 12:09:59'));

    expect($customer->emailVerifiedAt())->toEqual(new DateTimeImmutable('2026-11-08 12:09:59'))
        ->and($customer->emailConfirmationTokenHash())->toBeNull()
        ->and($customer->emailConfirmationTokenExpiresAt())->toBeNull();
});

it('rejects confirming the email with an expired token', function (): void {
    customerWaitingEmailConfirmation()->confirmEmail(new DateTimeImmutable('2026-11-08 12:10:00'));
})->throws(EmailConfirmationTokenExpiredException::class);

it('rejects confirming the email without a token', function (): void {
    verifiedCustomer()->confirmEmail(new DateTimeImmutable('2026-11-08 12:00:00'));
})->throws(EmailConfirmationTokenExpiredException::class);

it('rejects confirming the email of a deleted customer', function (): void {
    customerWaitingEmailConfirmation()
        ->deactivate(new DateTimeImmutable('2026-11-08 12:01:00'))
        ->confirmEmail(new DateTimeImmutable('2026-11-08 12:02:00'));
})->throws(EmailConfirmationTokenExpiredException::class);
