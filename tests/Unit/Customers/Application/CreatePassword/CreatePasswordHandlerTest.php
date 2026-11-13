<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAccounts;
use Tests\Fakes\Customers\FakeCustomerDocumentRepository;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakePasswordHasher;
use Tests\Fakes\Customers\FakePasswordTokenGenerator;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\CreatePassword\CreatePasswordCommand;
use ValorePay\Customers\Application\CreatePassword\CreatePasswordHandler;
use ValorePay\Customers\Application\CreatePassword\InvalidPasswordTokenException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function customersWithPasswordToken(): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->transactions = new FakeTransactionManager;
    $customers->save(new Customer(
        id: new CustomerId(FakeCustomerRepository::NEXT_ID),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: true,
        transfer: true,
        deletedAt: null,
        passwordTokenHash: FakePasswordTokenGenerator::TOKEN_HASH,
        passwordTokenExpiresAt: new DateTimeImmutable('2026-11-07 12:10:00'),
    ));

    return $customers;
}

function createPassword(FakeCustomerRepository $customers, string $token, string $now): void
{
    $handler = new CreatePasswordHandler($customers, new FakePasswordHasher, $customers->transactions, new FakeCustomerDocumentRepository, new FakeCustomerAccounts);

    $handler->handle(new CreatePasswordCommand($token, 'abcdef12', new DateTimeImmutable($now)));
}

it('stores the hashed password and clears the token under a row lock', function (): void {
    $customers = customersWithPasswordToken();

    createPassword($customers, FakePasswordTokenGenerator::TOKEN, '2026-11-07 12:05:00');

    expect($customers->saved[0]->passwordHash())->toBe('hashed:abcdef12')
        ->and($customers->saved[0]->passwordTokenHash())->toBeNull()
        ->and($customers->lockedTokenLoads)->toBe([['tokenHash' => FakePasswordTokenGenerator::TOKEN_HASH, 'inTransaction' => true]]);
});

it('rejects an unknown or expired token without changes', function (string $token, string $now): void {
    $customers = customersWithPasswordToken();

    expect(fn () => createPassword($customers, $token, $now))->toThrow(InvalidPasswordTokenException::class)
        ->and($customers->saved[0]->passwordHash())->toBeNull()
        ->and($customers->saved[0]->passwordTokenHash())->toBe(FakePasswordTokenGenerator::TOKEN_HASH);
})->with([
    'unknown token' => ['another-token', '2026-11-07 12:05:00'],
    'expired token' => [FakePasswordTokenGenerator::TOKEN, '2026-11-07 12:10:00'],
]);
