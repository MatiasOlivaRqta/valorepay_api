<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeIdentityVerificationGateway;
use Tests\Fakes\Customers\FakeKycVerificationRepository;
use Tests\Fakes\Customers\FakeVerificationEmailSender;
use ValorePay\Customers\Application\VerificationLink\VerificationLinkSender;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\KycVerification\KycDecision;

function linkSenderCustomer(): Customer
{
    return Customer::register(
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    );
}

it('records the verification with its Didit session and emails the link', function (): void {
    $verifications = new FakeKycVerificationRepository;
    $emails = new FakeVerificationEmailSender;
    $sender = new VerificationLinkSender(new FakeIdentityVerificationGateway, $emails, $verifications);

    $sent = $sender->send(linkSenderCustomer());

    expect($sent)->toBeTrue()
        ->and($verifications->saved)->toHaveCount(1)
        ->and($verifications->saved[0]->sessionId())->toBe(FakeIdentityVerificationGateway::SESSION_ID)
        ->and($verifications->saved[0]->customerId()->value)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->and($verifications->saved[0]->decision())->toEqual(new KycDecision('Not Started', null, null))
        ->and($emails->sent)->toBe([['email' => 'acme@valorepay.test', 'link' => FakeIdentityVerificationGateway::LINK]]);
});

it('records nothing and sends no email when Didit fails', function (): void {
    $verifications = new FakeKycVerificationRepository;
    $gateway = new FakeIdentityVerificationGateway;
    $gateway->unavailable = true;
    $emails = new FakeVerificationEmailSender;

    $sent = (new VerificationLinkSender($gateway, $emails, $verifications))->send(linkSenderCustomer());

    expect($sent)->toBeFalse()
        ->and($verifications->saved)->toBeEmpty()
        ->and($emails->sent)->toBeEmpty();
});

it('keeps a single verification when Didit returns the same session again', function (): void {
    $verifications = new FakeKycVerificationRepository;
    $sender = new VerificationLinkSender(new FakeIdentityVerificationGateway, new FakeVerificationEmailSender, $verifications);

    $sender->send(linkSenderCustomer());
    $sender->send(linkSenderCustomer());

    expect($verifications->saved)->toHaveCount(1);
});
