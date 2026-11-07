<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeIdentityVerificationGateway;
use Tests\Fakes\Customers\FakeKycVerificationRepository;
use Tests\Fakes\Customers\FakeTransactionManager;
use Tests\Fakes\Customers\FakeVerificationEmailSender;
use ValorePay\Customers\Application\ResendVerificationEmail\ResendVerificationEmailCommand;
use ValorePay\Customers\Application\ResendVerificationEmail\ResendVerificationEmailHandler;
use ValorePay\Customers\Application\VerificationLink\VerificationLinkSender;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function resendCommand(): ResendVerificationEmailCommand
{
    return new ResendVerificationEmailCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        customerId: FakeCustomerRepository::NEXT_ID,
        now: new DateTimeImmutable('2026-11-07 12:00:00'),
    );
}

function transactionsFor(FakeCustomerRepository $customers): FakeTransactionManager
{
    $customers->transactions = new FakeTransactionManager;

    return $customers->transactions;
}

function repositoryWithPendingCustomer(): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->save(Customer::register(
        new CustomerId(FakeCustomerRepository::NEXT_ID),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    ));

    return $customers;
}

it('resends the link, stores the send date and records the resend', function (): void {
    $customers = repositoryWithPendingCustomer();
    $gateway = new FakeIdentityVerificationGateway;
    $emails = new FakeVerificationEmailSender;
    $audit = new FakeCustomerAuditTrail;
    $handler = new ResendVerificationEmailHandler($customers, new VerificationLinkSender($gateway, $emails, new FakeKycVerificationRepository), $audit, transactionsFor($customers));

    $sent = $handler->handle(resendCommand());

    expect($sent)->toBeTrue()
        ->and($gateway->requests)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'type' => CustomerType::Business]])
        ->and($emails->sent)->toBe([['email' => 'acme@valorepay.test', 'link' => FakeIdentityVerificationGateway::LINK]])
        ->and($customers->saved[0]->verificationEmailSentAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->and($audit->resent)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]])
        ->and($audit->resendFailed)->toBeEmpty();
});

it('keeps the send date empty and records a failed resend when Didit fails', function (): void {
    $customers = repositoryWithPendingCustomer();
    $gateway = new FakeIdentityVerificationGateway;
    $gateway->unavailable = true;
    $emails = new FakeVerificationEmailSender;
    $audit = new FakeCustomerAuditTrail;
    $handler = new ResendVerificationEmailHandler($customers, new VerificationLinkSender($gateway, $emails, new FakeKycVerificationRepository), $audit, transactionsFor($customers));

    $sent = $handler->handle(resendCommand());

    expect($sent)->toBeFalse()
        ->and($emails->sent)->toBeEmpty()
        ->and($customers->saved[0]->verificationEmailSentAt())->toBeNull()
        ->and($audit->resendFailed)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]])
        ->and($audit->resent)->toBeEmpty();
});

it('keeps the send date empty and records a failed resend when the email fails', function (): void {
    $customers = repositoryWithPendingCustomer();
    $emails = new FakeVerificationEmailSender;
    $emails->failing = true;
    $audit = new FakeCustomerAuditTrail;
    $handler = new ResendVerificationEmailHandler($customers, new VerificationLinkSender(new FakeIdentityVerificationGateway, $emails, new FakeKycVerificationRepository), $audit, transactionsFor($customers));

    $sent = $handler->handle(resendCommand());

    expect($sent)->toBeFalse()
        ->and($customers->saved[0]->verificationEmailSentAt())->toBeNull()
        ->and($audit->resendFailed)->toHaveCount(1)
        ->and($audit->resent)->toBeEmpty();
});

it('loads the customer with a row lock inside a transaction', function (): void {
    $customers = repositoryWithPendingCustomer();
    $transactions = transactionsFor($customers);
    $handler = new ResendVerificationEmailHandler(
        $customers,
        new VerificationLinkSender(new FakeIdentityVerificationGateway, new FakeVerificationEmailSender, new FakeKycVerificationRepository),
        new FakeCustomerAuditTrail,
        $transactions,
    );

    $handler->handle(resendCommand());

    expect($transactions->runs)->toBe(1)
        ->and($customers->lockedLoads)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'inTransaction' => true]]);
});
