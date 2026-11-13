<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerDocumentRepository;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeKycVerificationRepository;
use Tests\Fakes\Customers\FakeKycWebhookEvents;
use Tests\Fakes\Customers\FakePasswordLinkEmailSender;
use Tests\Fakes\Customers\FakePasswordTokenGenerator;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\Contracts\KycWebhookEvent;
use ValorePay\Customers\Application\PasswordLink\PasswordLinkSender;
use ValorePay\Customers\Application\ProcessKycWebhook\ProcessKycWebhookCommand;
use ValorePay\Customers\Application\ProcessKycWebhook\ProcessKycWebhookHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\KycVerification\KycDecision;
use ValorePay\Customers\Domain\KycVerification\KycVerification;
use ValorePay\Customers\Domain\KycVerification\KycVerificationId;

const KYC_EVENT_ID = '5f0c1a2b-3c4d-4e5f-8a9b-0c1d2e3f4a5b';
const KYC_SESSION_ID = '11111111-2222-4333-8444-555555555555';
const PASSWORD_LINK_URL = 'https://client.valorepay.test/password';

final class KycWebhookScenario
{
    public FakeTransactionManager $transactions;

    public FakeCustomerRepository $customers;

    public FakeKycVerificationRepository $verifications;

    public FakeKycWebhookEvents $events;

    public FakeCustomerAuditTrail $audit;

    public FakePasswordLinkEmailSender $passwordEmails;

    public function __construct()
    {
        $this->transactions = new FakeTransactionManager;
        $this->customers = new FakeCustomerRepository;
        $this->customers->transactions = $this->transactions;
        $this->verifications = new FakeKycVerificationRepository;
        $this->verifications->transactions = $this->transactions;
        $this->events = new FakeKycWebhookEvents;
        $this->audit = new FakeCustomerAuditTrail;
        $this->passwordEmails = new FakePasswordLinkEmailSender;
        $this->passwordEmails->transactions = $this->transactions;

        $this->customers->save(Customer::register(
            new CustomerId(FakeCustomerRepository::NEXT_ID),
            'acme@valorepay.test',
            new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        ));
        $this->verifications->save(KycVerification::start(
            new KycVerificationId(FakeKycVerificationRepository::NEXT_ID),
            new CustomerId(FakeCustomerRepository::NEXT_ID),
            KYC_SESSION_ID,
        ));
    }

    public function handle(ProcessKycWebhookCommand $command): void
    {
        (new ProcessKycWebhookHandler(
            $this->customers,
            $this->verifications,
            $this->events,
            $this->audit,
            $this->transactions,
            new PasswordLinkSender(new FakePasswordTokenGenerator, $this->passwordEmails, PASSWORD_LINK_URL),
            new FakeCustomerDocumentRepository,
        ))->handle($command);
    }
}

function kycWebhookCommand(KycDecision $decision, bool $approved, string $sessionId = KYC_SESSION_ID): ProcessKycWebhookCommand
{
    return new ProcessKycWebhookCommand(
        eventId: KYC_EVENT_ID,
        sessionId: $sessionId,
        type: 'status.updated',
        decision: $decision,
        approved: $approved,
        receivedAt: new DateTimeImmutable('2026-11-07 12:00:00'),
        ipAddress: '18.203.201.92',
    );
}

it('records an approved decision, activates the customer under a row lock, marks the email as verified and audits it', function (): void {
    $scenario = new KycWebhookScenario;

    $scenario->handle(kycWebhookCommand(new KycDecision('Approved', null, null), approved: true));

    expect($scenario->verifications->saved[0]->decision())->toEqual(new KycDecision('Approved', null, null))
        ->and($scenario->verifications->saved[0]->decisionAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->and($scenario->verifications->lockedLoads)->toBe([['sessionId' => KYC_SESSION_ID, 'inTransaction' => true]])
        ->and($scenario->events->recorded)->toEqual([new KycWebhookEvent(FakeKycVerificationRepository::NEXT_ID, 'status.updated', 'kyc.status_changed', KYC_EVENT_ID, 'Approved')])
        ->and($scenario->customers->saved[0]->active())->toBeTrue()
        ->and($scenario->customers->saved[0]->emailVerifiedAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->and($scenario->customers->lockedLoads)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'inTransaction' => true]])
        ->and($scenario->audit->activated)->toBe([['customerId' => FakeCustomerRepository::NEXT_ID, 'ipAddress' => '18.203.201.92', 'wasActive' => false, 'isActive' => true]]);
});

it('records a declined decision with its code and reason without activating the customer', function (): void {
    $scenario = new KycWebhookScenario;

    $scenario->handle(kycWebhookCommand(new KycDecision('Declined', 'DOCUMENT_EXPIRED', 'The document is expired.'), approved: false));

    expect($scenario->verifications->saved[0]->decision())->toEqual(new KycDecision('Declined', 'DOCUMENT_EXPIRED', 'The document is expired.'))
        ->and($scenario->events->recorded)->toHaveCount(1)
        ->and($scenario->customers->saved[0]->active())->toBeFalse()
        ->and($scenario->audit->activated)->toBeEmpty();
});

it('ignores a webhook for an unknown session', function (): void {
    $scenario = new KycWebhookScenario;

    $scenario->handle(kycWebhookCommand(new KycDecision('Approved', null, null), approved: true, sessionId: '99999999-2222-4333-8444-555555555555'));

    expect($scenario->events->recorded)->toBeEmpty()
        ->and($scenario->verifications->saved[0]->decision()->status)->toBe('Not Started')
        ->and($scenario->customers->saved[0]->active())->toBeFalse();
});

it('ignores an event that was already processed', function (): void {
    $scenario = new KycWebhookScenario;
    $scenario->events->recorded = [new KycWebhookEvent(FakeKycVerificationRepository::NEXT_ID, 'status.updated', 'kyc.status_changed', KYC_EVENT_ID, 'Approved')];

    $scenario->handle(kycWebhookCommand(new KycDecision('Approved', null, null), approved: true));

    expect($scenario->verifications->saved[0]->decision()->status)->toBe('Not Started')
        ->and($scenario->customers->saved[0]->active())->toBeFalse()
        ->and($scenario->audit->activated)->toBeEmpty();
});

it('issues a password token and emails the link after the transaction when the KYC is approved', function (): void {
    $scenario = new KycWebhookScenario;

    $scenario->handle(kycWebhookCommand(new KycDecision('Approved', null, null), approved: true));

    expect($scenario->customers->saved[0]->passwordTokenHash())->toBe(FakePasswordTokenGenerator::TOKEN_HASH)
        ->and($scenario->customers->saved[0]->passwordTokenExpiresAt())->toEqual(new DateTimeImmutable('2026-11-07 12:10:00'))
        ->and($scenario->passwordEmails->sent)->toBe([[
            'email' => 'acme@valorepay.test',
            'link' => 'https://client.valorepay.test/password?token=plain-password-token',
            'inTransaction' => false,
        ]]);
});

it('keeps the customer active with its token when the password link email fails', function (): void {
    $scenario = new KycWebhookScenario;
    $scenario->passwordEmails->failing = true;

    $scenario->handle(kycWebhookCommand(new KycDecision('Approved', null, null), approved: true));

    expect($scenario->customers->saved[0]->active())->toBeTrue()
        ->and($scenario->customers->saved[0]->passwordTokenHash())->toBe(FakePasswordTokenGenerator::TOKEN_HASH)
        ->and($scenario->passwordEmails->sent)->toBeEmpty();
});

it('sends no password link when the KYC is not approved', function (): void {
    $scenario = new KycWebhookScenario;

    $scenario->handle(kycWebhookCommand(new KycDecision('Declined', null, null), approved: false));

    expect($scenario->customers->saved[0]->passwordTokenHash())->toBeNull()
        ->and($scenario->passwordEmails->sent)->toBeEmpty();
});
