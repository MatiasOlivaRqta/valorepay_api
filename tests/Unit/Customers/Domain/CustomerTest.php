<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

it('registers an inactive customer with transfers disabled', function (): void {
    $profile = new CustomerProfile(
        type: CustomerType::Business,
        nick: 'Acme',
        firstName: null,
        lastName: null,
        dob: null,
        gender: null,
        isPep: false,
    );

    $customer = Customer::register(
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        'acme@valorepay.test',
        $profile,
    );

    expect($customer->id()->value)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->and($customer->email())->toBe('acme@valorepay.test')
        ->and($customer->profile())->toBe($profile)
        ->and($customer->active())->toBeFalse()
        ->and($customer->transfer())->toBeFalse()
        ->and($customer->deletedAt())->toBeNull();
});
