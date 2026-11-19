<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeClientTokens;
use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakePasswordHasher;
use Tests\Fakes\Customers\FakeTwoFactorAttemptLimiter;
use Tests\Fakes\Customers\FakeTwoFactorAuthenticator;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\ThrottledVerifyTwoFactorChallengeHandler;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

const THROTTLED_CUSTOMER_ID = '1c8a4b63-4a2f-4d8b-8b66-3a7a2e1d9f22';

beforeEach(function (): void {
    $customers = new FakeCustomerRepository;
    $customers->save(new Customer(
        id: new CustomerId(THROTTLED_CUSTOMER_ID),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: true,
        transfer: true,
        deletedAt: null,
        passwordHash: 'hashed:correct-password',
        twoFactorSecret: FakeTwoFactorAuthenticator::SECRET,
    ));
    $this->tokens = new FakeClientTokens;
    $this->attempts = new FakeTwoFactorAttemptLimiter;
    $this->handler = new ThrottledVerifyTwoFactorChallengeHandler(
        new VerifyTwoFactorChallengeHandler($customers, new FakeTwoFactorAuthenticator, $this->tokens, new FakePasswordHasher, new FakeCustomerAuditTrail),
        $this->attempts,
        $this->tokens,
    );
});

function failChallenge(ThrottledVerifyTwoFactorChallengeHandler $handler, int $times): void
{
    foreach (range(1, $times) as $attempt) {
        try {
            $handler->handle(new VerifyTwoFactorChallengeCommand(THROTTLED_CUSTOMER_ID, '000000', '203.0.113.7'));
        } catch (InvalidTwoFactorCodeException) {
        }
    }
}

it('locks the code step after 5 invalid codes, even with a correct code, and revokes the limited token', function (): void {
    failChallenge($this->handler, 5);

    expect(fn () => $this->handler->handle(new VerifyTwoFactorChallengeCommand(THROTTLED_CUSTOMER_ID, FakeTwoFactorAuthenticator::VALID_CODE, '203.0.113.7')))
        ->toThrow(TooManyTwoFactorAttemptsException::class);

    expect($this->tokens->revokedTwoFactorFor)->toBe([THROTTLED_CUSTOMER_ID]);
});

it('clears the wrong-code count after a correct code', function (): void {
    failChallenge($this->handler, 4);

    $this->handler->handle(new VerifyTwoFactorChallengeCommand(THROTTLED_CUSTOMER_ID, FakeTwoFactorAuthenticator::VALID_CODE, '203.0.113.7'));
    failChallenge($this->handler, 4);

    expect($this->attempts->isLockedOut(THROTTLED_CUSTOMER_ID))->toBeFalse();
});
