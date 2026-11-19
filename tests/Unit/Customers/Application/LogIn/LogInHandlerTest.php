<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeClientTokens;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakePasswordHasher;
use ValorePay\Customers\Application\LogIn\InvalidCredentialsException;
use ValorePay\Customers\Application\LogIn\LogInCommand;
use ValorePay\Customers\Application\LogIn\LogInHandler;
use ValorePay\Customers\Application\LogIn\TwoFactorStep;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function logInCustomer(
    string $id,
    string $email,
    bool $active = true,
    ?string $passwordHash = 'hashed:correct-password',
    ?string $twoFactorSecret = null,
): Customer {
    return new Customer(
        id: new CustomerId($id),
        email: $email,
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: $active,
        transfer: $active,
        deletedAt: null,
        passwordHash: $passwordHash,
        twoFactorSecret: $twoFactorSecret,
    );
}

beforeEach(function (): void {
    $this->customers = new FakeCustomerRepository;
    $this->customers->save(logInCustomer('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11', 'acme@valorepay.test'));
    $this->customers->save(logInCustomer('1c8a4b63-4a2f-4d8b-8b66-3a7a2e1d9f22', 'secure@valorepay.test', twoFactorSecret: 'JBSWY3DPEHPK3PXP'));
    $this->customers->save(logInCustomer('2d9b5c74-5b3a-4e9c-9c77-4b8b3f2e0a33', 'inactive@valorepay.test', active: false));
    $this->customers->save(logInCustomer('3eac6d85-6c4b-4fad-8d88-5c9c4a3f1b44', 'nopassword@valorepay.test', passwordHash: null));
    $this->hasher = new FakePasswordHasher;
    $this->handler = new LogInHandler($this->customers, $this->hasher, new FakeClientTokens);
});

it('returns the setup step and a two-factor token for a customer without two-factor', function (): void {
    $result = $this->handler->handle(new LogInCommand('acme@valorepay.test', 'correct-password', '203.0.113.7'));

    expect($result->step)->toBe(TwoFactorStep::Setup)
        ->and($result->token)->toBe('two-factor-token:0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11');
});

it('returns the challenge step for a customer with two-factor', function (): void {
    $result = $this->handler->handle(new LogInCommand('secure@valorepay.test', 'correct-password', '203.0.113.7'));

    expect($result->step)->toBe(TwoFactorStep::Challenge);
});

it('rejects with invalid credentials', function (string $email, string $password): void {
    $this->handler->handle(new LogInCommand($email, $password, '203.0.113.7'));
})->with([
    'wrong password' => ['acme@valorepay.test', 'wrong-password'],
    'unknown email' => ['nobody@valorepay.test', 'correct-password'],
    'inactive customer' => ['inactive@valorepay.test', 'correct-password'],
    'customer without password' => ['nopassword@valorepay.test', 'correct-password'],
])->throws(InvalidCredentialsException::class);

it('hashes the password even when the email is unknown', function (): void {
    try {
        $this->handler->handle(new LogInCommand('nobody@valorepay.test', 'correct-password', '203.0.113.7'));
    } catch (InvalidCredentialsException) {
    }

    expect($this->hasher->hashed)->toBe(['correct-password']);
});
