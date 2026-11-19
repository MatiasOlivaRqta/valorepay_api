<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeClientTokens;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeTwoFactorAuthenticator;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

const CHALLENGE_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $customers = new FakeCustomerRepository;
    $customers->save(new Customer(
        id: new CustomerId(CHALLENGE_CUSTOMER_ID),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: true,
        transfer: true,
        deletedAt: null,
        passwordHash: 'hashed:correct-password',
        twoFactorSecret: FakeTwoFactorAuthenticator::SECRET,
    ));
    $this->tokens = new FakeClientTokens;
    $this->handler = new VerifyTwoFactorChallengeHandler($customers, new FakeTwoFactorAuthenticator, $this->tokens);
});

it('issues a client token and revokes the two-factor token for a valid code', function (): void {
    $token = $this->handler->handle(new VerifyTwoFactorChallengeCommand(CHALLENGE_CUSTOMER_ID, FakeTwoFactorAuthenticator::VALID_CODE));

    expect($token)->toBe('client-token:'.CHALLENGE_CUSTOMER_ID)
        ->and($this->tokens->revokedTwoFactorFor)->toBe([CHALLENGE_CUSTOMER_ID]);
});

it('issues nothing for an invalid code', function (): void {
    expect(fn () => $this->handler->handle(new VerifyTwoFactorChallengeCommand(CHALLENGE_CUSTOMER_ID, '000000')))
        ->toThrow(InvalidTwoFactorCodeException::class);

    expect($this->tokens->revokedTwoFactorFor)->toBe([]);
});
