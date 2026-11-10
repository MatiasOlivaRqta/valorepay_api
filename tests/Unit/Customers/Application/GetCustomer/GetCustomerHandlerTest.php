<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerRepository;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\GetCustomer\GetCustomerCommand;
use ValorePay\Customers\Application\GetCustomer\GetCustomerHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

it('returns the customer', function (): void {
    $customers = new FakeCustomerRepository;
    $customers->save(Customer::register(
        new CustomerId(FakeCustomerRepository::NEXT_ID),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    ));

    $customer = (new GetCustomerHandler($customers))->handle(new GetCustomerCommand(FakeCustomerRepository::NEXT_ID));

    expect($customer->id()->value)->toBe(FakeCustomerRepository::NEXT_ID)
        ->and($customer->email())->toBe('acme@valorepay.test');
});

it('throws when the customer does not exist', function (): void {
    (new GetCustomerHandler(new FakeCustomerRepository))->handle(new GetCustomerCommand(FakeCustomerRepository::NEXT_ID));
})->throws(CustomerNotFoundException::class);
