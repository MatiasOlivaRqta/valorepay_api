<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeClientTokens;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeTwoFactorAuthenticator;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingCommand;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingHandler;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

const LINKING_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->customers = new FakeCustomerRepository;
    $this->customers->save(new Customer(
        id: new CustomerId(LINKING_CUSTOMER_ID),
        email: 'acme@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
        active: true,
        transfer: true,
        deletedAt: null,
        passwordHash: 'hashed:correct-password',
        pendingTwoFactorSecret: FakeTwoFactorAuthenticator::SECRET,
    ));
    $this->tokens = new FakeClientTokens;
    $this->handler = new ConfirmTwoFactorLinkingHandler($this->customers, new FakeTwoFactorAuthenticator, $this->tokens);
});

it('enables two-factor and issues a client token for a valid code', function (): void {
    $token = $this->handler->handle(new ConfirmTwoFactorLinkingCommand(LINKING_CUSTOMER_ID, FakeTwoFactorAuthenticator::VALID_CODE));

    expect($token)->toBe('client-token:'.LINKING_CUSTOMER_ID)
        ->and($this->customers->findById(new CustomerId(LINKING_CUSTOMER_ID))?->isTwoFactorEnabled())->toBeTrue()
        ->and($this->tokens->revokedTwoFactorFor)->toBe([LINKING_CUSTOMER_ID]);
});

it('does not link the authenticator for an invalid code', function (): void {
    expect(fn () => $this->handler->handle(new ConfirmTwoFactorLinkingCommand(LINKING_CUSTOMER_ID, '000000')))
        ->toThrow(InvalidTwoFactorCodeException::class);

    expect($this->customers->findById(new CustomerId(LINKING_CUSTOMER_ID))?->isTwoFactorEnabled())->toBeFalse()
        ->and($this->tokens->revokedTwoFactorFor)->toBe([]);
});
