<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeClientTokens;
use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakePasswordHasher;
use Tests\Fakes\Customers\FakeTwoFactorAuthenticator;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\RecoveryCode;

const CHALLENGE_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->customers = new FakeCustomerRepository;
    $this->customers->save(new Customer(
        id: new CustomerId(CHALLENGE_CUSTOMER_ID),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: true,
        transfer: true,
        deletedAt: null,
        passwordHash: 'hashed:correct-password',
        twoFactorSecret: FakeTwoFactorAuthenticator::SECRET,
        recoveryCodes: [
            new RecoveryCode('hashed:abcde-12345'),
            new RecoveryCode('hashed:usedd-00000', new DateTimeImmutable('2026-11-18 10:00:00')),
        ],
    ));
    $this->tokens = new FakeClientTokens;
    $this->auditTrail = new FakeCustomerAuditTrail;
    $this->handler = new VerifyTwoFactorChallengeHandler(
        $this->customers,
        new FakeTwoFactorAuthenticator,
        $this->tokens,
        new FakePasswordHasher,
        $this->auditTrail,
    );
});

it('issues a client token and revokes the two-factor token for a valid code', function (): void {
    $token = $this->handler->handle(new VerifyTwoFactorChallengeCommand(CHALLENGE_CUSTOMER_ID, FakeTwoFactorAuthenticator::VALID_CODE, '203.0.113.7'));

    expect($token)->toBe('client-token:'.CHALLENGE_CUSTOMER_ID)
        ->and($this->tokens->revokedTwoFactorFor)->toBe([CHALLENGE_CUSTOMER_ID]);
});

it('issues nothing for an invalid code', function (): void {
    expect(fn () => $this->handler->handle(new VerifyTwoFactorChallengeCommand(CHALLENGE_CUSTOMER_ID, '000000', '203.0.113.7')))
        ->toThrow(InvalidTwoFactorCodeException::class);

    expect($this->tokens->revokedTwoFactorFor)->toBe([]);
});

it('accepts an unused recovery code, consumes it and audits it with the IP', function (): void {
    $token = $this->handler->handle(new VerifyTwoFactorChallengeCommand(CHALLENGE_CUSTOMER_ID, 'abcde-12345', '203.0.113.7'));

    expect($token)->toBe('client-token:'.CHALLENGE_CUSTOMER_ID)
        ->and($this->customers->findById(new CustomerId(CHALLENGE_CUSTOMER_ID))?->unusedRecoveryCodeHashes())->toBe([])
        ->and($this->auditTrail->recoveryCodeUsed)->toBe([
            ['customerId' => CHALLENGE_CUSTOMER_ID, 'ipAddress' => '203.0.113.7'],
        ]);
});

it('rejects a recovery code that was already used', function (): void {
    expect(fn () => $this->handler->handle(new VerifyTwoFactorChallengeCommand(CHALLENGE_CUSTOMER_ID, 'usedd-00000', '203.0.113.7')))
        ->toThrow(InvalidTwoFactorCodeException::class);

    expect($this->tokens->revokedTwoFactorFor)->toBe([])
        ->and($this->auditTrail->recoveryCodeUsed)->toBe([]);
});
