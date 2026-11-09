<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\ConfirmEmail\ConfirmEmailCommand;
use ValorePay\Customers\Application\ConfirmEmail\ConfirmEmailHandler;
use ValorePay\Customers\Application\ConfirmEmail\InvalidEmailConfirmationTokenException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

const CONFIRMATION_PLAIN_TOKEN = 'plain-confirmation-token';

function confirmEmailCommand(string $token = CONFIRMATION_PLAIN_TOKEN, string $now = '2026-11-08 12:05:00'): ConfirmEmailCommand
{
    return new ConfirmEmailCommand(
        token: $token,
        ipAddress: '203.0.113.10',
        now: new DateTimeImmutable($now),
    );
}

function customersWaitingConfirmation(): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->transactions = new FakeTransactionManager;
    $profile = new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false);
    $customers->save(Customer::register(new CustomerId(FakeCustomerRepository::NEXT_ID), 'acme@valorepay.test', $profile)
        ->update('corp@valorepay.test', $profile, new DateTimeImmutable('2026-11-08'))
        ->issueEmailConfirmationToken(hash('sha256', CONFIRMATION_PLAIN_TOKEN), new DateTimeImmutable('2026-11-08 12:00:00')));

    return $customers;
}

it('confirms the email under a row lock and records it', function (): void {
    $customers = customersWaitingConfirmation();
    $audit = new FakeCustomerAuditTrail;

    (new ConfirmEmailHandler($customers, $audit, $customers->transactions))->handle(confirmEmailCommand());

    expect($customers->saved[0]->emailVerifiedAt())->toEqual(new DateTimeImmutable('2026-11-08 12:05:00'))
        ->and($customers->lockedTokenLoads)->toBe([['tokenHash' => hash('sha256', CONFIRMATION_PLAIN_TOKEN), 'inTransaction' => true]])
        ->and($audit->emailConfirmed)->toBe([['customerId' => FakeCustomerRepository::NEXT_ID, 'ipAddress' => '203.0.113.10']]);
});

it('rejects an unknown or expired token without recording anything', function (string $token, string $now): void {
    $customers = customersWaitingConfirmation();
    $audit = new FakeCustomerAuditTrail;
    $handler = new ConfirmEmailHandler($customers, $audit, $customers->transactions);

    expect(fn () => $handler->handle(confirmEmailCommand($token, $now)))->toThrow(InvalidEmailConfirmationTokenException::class)
        ->and($audit->emailConfirmed)->toBeEmpty()
        ->and($customers->saved[0]->emailVerifiedAt())->toBeNull();
})->with([
    'unknown token' => ['unknown-token', '2026-11-08 12:05:00'],
    'expired token' => [CONFIRMATION_PLAIN_TOKEN, '2026-11-08 12:10:00'],
]);
