<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\Exceptions\InvalidPasswordException;
use ValorePay\Customers\Domain\Customer\PasswordPolicy;

it('accepts a password of 8 characters with letters and numbers', function (): void {
    PasswordPolicy::assertValid('abcdef12');

    expect(true)->toBeTrue();
});

it('rejects a password that is too short, has no letter or has no number', function (string $password): void {
    PasswordPolicy::assertValid($password);
})->with([
    'too short' => 'abcde12',
    'no letter' => '12345678',
    'no number' => 'abcdefgh',
])->throws(InvalidPasswordException::class);

it('accepts letters outside ASCII', function (): void {
    PasswordPolicy::assertValid('ñññññññ1');

    expect(true)->toBeTrue();
});
