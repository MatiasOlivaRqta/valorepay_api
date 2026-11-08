<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeEmailConfirmationEmailSender;
use Tests\Fakes\Customers\FakePasswordTokenGenerator;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\EmailConfirmation\EmailConfirmationLinkSender;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerCommand;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

const EMAIL_CONFIRMATION_URL = 'https://client.valorepay.test/email/confirm';

function updateCommand(string $customerId = FakeCustomerRepository::NEXT_ID, string $email = 'corp@valorepay.test'): UpdateCustomerCommand
{
    return new UpdateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        customerId: $customerId,
        email: $email,
        profile: new CustomerProfile(CustomerType::Business, 'Acme Corp', null, null, null, null, false),
        now: new DateTimeImmutable('2026-11-08 12:00:00'),
    );
}

function customersForUpdate(): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->transactions = new FakeTransactionManager;
    $customers->save(Customer::register(
        new CustomerId(FakeCustomerRepository::NEXT_ID),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    ));

    return $customers;
}

function updateHandler(FakeCustomerRepository $customers, FakeCustomerAuditTrail $audit, FakeEmailConfirmationEmailSender $emails): UpdateCustomerHandler
{
    return new UpdateCustomerHandler(
        $customers,
        $audit,
        $customers->transactions,
        new EmailConfirmationLinkSender(new FakePasswordTokenGenerator, $emails, EMAIL_CONFIRMATION_URL),
    );
}

it('updates the customer under a row lock and records it', function (): void {
    $customers = customersForUpdate();
    $audit = new FakeCustomerAuditTrail;

    $result = updateHandler($customers, $audit, new FakeEmailConfirmationEmailSender)->handle(updateCommand());

    expect($customers->saved[0]->email())->toBe('corp@valorepay.test')
        ->and($customers->saved[0]->profile()->nick)->toBe('Acme Corp')
        ->and($result->customer)->toBe($customers->saved[0])
        ->and($customers->lockedLoads)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'inTransaction' => true]])
        ->and($audit->updated)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]]);
});

it('sends a confirmation link with a hashed token to the new email', function (): void {
    $customers = customersForUpdate();
    $emails = new FakeEmailConfirmationEmailSender;

    $result = updateHandler($customers, new FakeCustomerAuditTrail, $emails)->handle(updateCommand());

    expect($result->confirmationLinkSent)->toBeTrue()
        ->and($emails->sent)->toBe([['email' => 'corp@valorepay.test', 'link' => EMAIL_CONFIRMATION_URL.'?token='.FakePasswordTokenGenerator::TOKEN]])
        ->and($customers->saved[0]->emailConfirmationTokenHash())->toBe(FakePasswordTokenGenerator::TOKEN_HASH)
        ->and($customers->saved[0]->emailConfirmationTokenExpiresAt())->toEqual(new DateTimeImmutable('2026-11-08 12:10:00'));
});

it('does not send a confirmation link when the email does not change', function (): void {
    $customers = customersForUpdate();
    $emails = new FakeEmailConfirmationEmailSender;

    $result = updateHandler($customers, new FakeCustomerAuditTrail, $emails)->handle(updateCommand(email: 'acme@valorepay.test'));

    expect($result->confirmationLinkSent)->toBeFalse()
        ->and($emails->sent)->toBeEmpty()
        ->and($customers->saved[0]->emailConfirmationTokenHash())->toBeNull();
});

it('fails without recording anything when the confirmation email cannot be sent', function (): void {
    $customers = customersForUpdate();
    $audit = new FakeCustomerAuditTrail;
    $emails = new FakeEmailConfirmationEmailSender;
    $emails->failing = true;
    $handler = updateHandler($customers, $audit, $emails);

    expect(fn () => $handler->handle(updateCommand()))->toThrow(VerificationEmailFailedException::class)
        ->and($audit->updated)->toBeEmpty();
});

it('rejects an unknown customer without recording anything', function (): void {
    $customers = customersForUpdate();
    $audit = new FakeCustomerAuditTrail;
    $handler = updateHandler($customers, $audit, new FakeEmailConfirmationEmailSender);

    expect(fn () => $handler->handle(updateCommand('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f')))->toThrow(CustomerNotFoundException::class)
        ->and($audit->updated)->toBeEmpty();
});
