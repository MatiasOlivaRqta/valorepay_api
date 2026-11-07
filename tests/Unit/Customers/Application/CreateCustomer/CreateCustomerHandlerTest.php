<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeIdentityVerificationGateway;
use Tests\Fakes\Customers\FakeKycVerificationRepository;
use Tests\Fakes\Customers\FakeVerificationEmailSender;
use ValorePay\Customers\Application\CreateCustomer\CreateCustomerCommand;
use ValorePay\Customers\Application\CreateCustomer\CreateCustomerHandler;
use ValorePay\Customers\Application\VerificationLink\VerificationLinkSender;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

it('saves the customer, records the audit entry and sends the link', function (): void {
    $customers = new FakeCustomerRepository;
    $gateway = new FakeIdentityVerificationGateway;
    $emails = new FakeVerificationEmailSender;
    $audit = new FakeCustomerAuditTrail;
    $handler = new CreateCustomerHandler($customers, new VerificationLinkSender($gateway, $emails, new FakeKycVerificationRepository), $audit);

    $result = $handler->handle(new CreateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        now: new DateTimeImmutable('2026-11-07 12:00:00'),
    ));

    expect($customers->saved)->toHaveCount(1)
        ->and($customers->saved[0]->email())->toBe('acme@valorepay.test')
        ->and($customers->saved[0]->active())->toBeFalse()
        ->and($audit->recorded)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]])
        ->and($gateway->requests)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'type' => CustomerType::Business]])
        ->and($emails->sent)->toBe([['email' => 'acme@valorepay.test', 'link' => FakeIdentityVerificationGateway::LINK]])
        ->and($customers->saved[0]->verificationEmailSentAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->and($result->customer)->toBe($customers->saved[0])
        ->and($result->verificationLinkSent)->toBeTrue();
});

it('keeps the customer and sends no email when Didit fails', function (): void {
    $customers = new FakeCustomerRepository;
    $gateway = new FakeIdentityVerificationGateway;
    $gateway->unavailable = true;
    $emails = new FakeVerificationEmailSender;
    $audit = new FakeCustomerAuditTrail;
    $handler = new CreateCustomerHandler($customers, new VerificationLinkSender($gateway, $emails, new FakeKycVerificationRepository), $audit);

    $result = $handler->handle(new CreateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        now: new DateTimeImmutable('2026-11-07 12:00:00'),
    ));

    expect($customers->saved)->toHaveCount(1)
        ->and($audit->recorded)->toHaveCount(1)
        ->and($emails->sent)->toBeEmpty()
        ->and($customers->saved[0]->verificationEmailSentAt())->toBeNull()
        ->and($result->verificationLinkSent)->toBeFalse();
});

it('keeps the customer and reports the link as pending when the email fails', function (): void {
    $customers = new FakeCustomerRepository;
    $emails = new FakeVerificationEmailSender;
    $emails->failing = true;
    $audit = new FakeCustomerAuditTrail;
    $handler = new CreateCustomerHandler($customers, new VerificationLinkSender(new FakeIdentityVerificationGateway, $emails, new FakeKycVerificationRepository), $audit);

    $result = $handler->handle(new CreateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        now: new DateTimeImmutable('2026-11-07 12:00:00'),
    ));

    expect($customers->saved)->toHaveCount(1)
        ->and($audit->recorded)->toHaveCount(1)
        ->and($customers->saved[0]->verificationEmailSentAt())->toBeNull()
        ->and($result->verificationLinkSent)->toBeFalse();
});
