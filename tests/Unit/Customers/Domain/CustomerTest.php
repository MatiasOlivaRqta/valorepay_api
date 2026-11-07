<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotPendingException;
use ValorePay\Customers\Domain\Customer\Exceptions\VerificationEmailCooldownException;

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

it('activates a pending customer and enables its transfers', function (): void {
    $customer = Customer::register(
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        'acme@valorepay.test',
        businessProfile(),
    );

    $activated = $customer->activate();

    expect($activated->active())->toBeTrue()
        ->and($activated->transfer())->toBeTrue();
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

    $customer->activate();
})->with([
    'active customer' => [true, null],
    'deleted customer' => [false, '2026-11-01 09:00:00'],
])->throws(CustomerNotPendingException::class);
