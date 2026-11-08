<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerUnderageException;
use ValorePay\Customers\Domain\Customer\Exceptions\InvalidCustomerProfileException;
use ValorePay\Customers\Domain\Customer\Gender;

it('rejects a type C profile without personal data', function (array $missingData): void {
    new CustomerProfile(...[
        'type' => CustomerType::Client,
        'nick' => null,
        'firstName' => 'Alex',
        'lastName' => 'Garcia',
        'dob' => new DateTimeImmutable('1990-05-15'),
        'gender' => Gender::NotSpecified,
        'isPep' => false,
        ...$missingData,
    ]);
})->with([
    'without first name' => [['firstName' => null]],
    'without last name' => [['lastName' => null]],
    'without date of birth' => [['dob' => null]],
    'without gender' => [['gender' => null]],
])->throws(InvalidCustomerProfileException::class);

it('rejects a type B profile without nick', function (): void {
    new CustomerProfile(
        type: CustomerType::Business,
        nick: null,
        firstName: null,
        lastName: null,
        dob: null,
        gender: null,
        isPep: false,
    );
})->throws(InvalidCustomerProfileException::class);

it('drops the nick for a type C profile', function (): void {
    $profile = new CustomerProfile(
        type: CustomerType::Client,
        nick: 'Acme',
        firstName: 'Alex',
        lastName: 'Garcia',
        dob: new DateTimeImmutable('1990-05-15'),
        gender: Gender::NotSpecified,
        isPep: true,
    );

    expect($profile->nick)->toBeNull()
        ->and($profile->isPep)->toBeTrue();
});

it('forces is_pep to false for a type B profile', function (): void {
    $profile = new CustomerProfile(
        type: CustomerType::Business,
        nick: 'Acme',
        firstName: null,
        lastName: null,
        dob: null,
        gender: null,
        isPep: true,
    );

    expect($profile->isPep)->toBeFalse()
        ->and($profile->nick)->toBe('Acme');
});

function clientProfileBornOn(string $dob): CustomerProfile
{
    return new CustomerProfile(CustomerType::Client, null, 'Alex', 'Garcia', new DateTimeImmutable($dob), Gender::NotSpecified, false);
}

it('rejects a type C profile under 18 years old', function (): void {
    clientProfileBornOn('2008-11-09')->assertIsAdult(new DateTimeImmutable('2026-11-08'));
})->throws(CustomerUnderageException::class);

it('accepts a type C profile that turns 18 today', function (): void {
    clientProfileBornOn('2008-11-08')->assertIsAdult(new DateTimeImmutable('2026-11-08'));

    expect(true)->toBeTrue();
});

it('does not apply the age rule to a type B profile', function (): void {
    (new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false))
        ->assertIsAdult(new DateTimeImmutable('2026-11-08'));

    expect(true)->toBeTrue();
});
