<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakePasswordLinkEmailSender;
use Tests\Fakes\Customers\FakePasswordTokenGenerator;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\PasswordLink\PasswordLinkSender;
use ValorePay\Customers\Application\RequestPasswordLink\RequestPasswordLinkCommand;
use ValorePay\Customers\Application\RequestPasswordLink\RequestPasswordLinkHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function customersWith(bool $active, ?string $passwordHash): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->transactions = new FakeTransactionManager;
    $customers->save(new Customer(
        id: new CustomerId(FakeCustomerRepository::NEXT_ID),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: $active,
        transfer: $active,
        deletedAt: null,
        passwordHash: $passwordHash,
        passwordTokenHash: 'previous-token-hash',
        passwordTokenExpiresAt: new DateTimeImmutable('2026-11-07 11:50:00'),
    ));

    return $customers;
}

function requestPasswordLink(FakeCustomerRepository $customers, FakePasswordLinkEmailSender $emails, string $email): void
{
    $emails->transactions = $customers->transactions;
    $handler = new RequestPasswordLinkHandler(
        $customers,
        new PasswordLinkSender(new FakePasswordTokenGenerator, $emails, 'https://client.valorepay.test/password'),
        $customers->transactions,
    );

    $handler->handle(new RequestPasswordLinkCommand($email, new DateTimeImmutable('2026-11-07 12:00:00')));
}

it('issues a new token and emails it to an active customer without a password', function (): void {
    $customers = customersWith(active: true, passwordHash: null);
    $emails = new FakePasswordLinkEmailSender;

    requestPasswordLink($customers, $emails, 'acme@valorepay.test');

    expect($customers->saved[0]->passwordTokenHash())->toBe(FakePasswordTokenGenerator::TOKEN_HASH)
        ->and($customers->saved[0]->passwordTokenExpiresAt())->toEqual(new DateTimeImmutable('2026-11-07 12:10:00'))
        ->and($customers->lockedEmailLoads)->toBe([['email' => 'acme@valorepay.test', 'inTransaction' => true]])
        ->and($emails->sent)->toBe([[
            'email' => 'acme@valorepay.test',
            'link' => 'https://client.valorepay.test/password?token=plain-password-token',
            'inTransaction' => false,
        ]]);
});

it('does nothing for an unknown email, a pending customer or one with a password', function (string $email, bool $active, ?string $passwordHash): void {
    $customers = customersWith($active, $passwordHash);
    $emails = new FakePasswordLinkEmailSender;

    requestPasswordLink($customers, $emails, $email);

    expect($customers->saved[0]->passwordTokenHash())->toBe('previous-token-hash')
        ->and($emails->sent)->toBeEmpty();
})->with([
    'unknown email' => ['nobody@valorepay.test', true, null],
    'pending customer' => ['acme@valorepay.test', false, null],
    'customer with a password' => ['acme@valorepay.test', true, 'password-hash'],
]);
