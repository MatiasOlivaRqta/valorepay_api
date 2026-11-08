<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerCommand;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function updateCommand(string $customerId = FakeCustomerRepository::NEXT_ID): UpdateCustomerCommand
{
    return new UpdateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        customerId: $customerId,
        email: 'corp@valorepay.test',
        profile: new CustomerProfile(CustomerType::Business, 'Acme Corp', null, null, null, null, false),
        now: new DateTimeImmutable('2026-11-08 12:00:00'),
    );
}

function customersForUpdate(): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->transactions = new FakeTransactionManager;
    $customers->save(Customer::register(
        new CustomerId(FakeCustomerRepository::NEXT_ID),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    ));

    return $customers;
}

it('updates the customer under a row lock and records it', function (): void {
    $customers = customersForUpdate();
    $audit = new FakeCustomerAuditTrail;

    $customer = (new UpdateCustomerHandler($customers, $audit, $customers->transactions))->handle(updateCommand());

    expect($customers->saved[0]->email())->toBe('corp@valorepay.test')
        ->and($customers->saved[0]->profile()->nick)->toBe('Acme Corp')
        ->and($customer)->toBe($customers->saved[0])
        ->and($customers->lockedLoads)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'inTransaction' => true]])
        ->and($audit->updated)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]]);
});

it('rejects an unknown customer without recording anything', function (): void {
    $customers = customersForUpdate();
    $audit = new FakeCustomerAuditTrail;
    $handler = new UpdateCustomerHandler($customers, $audit, $customers->transactions);

    expect(fn () => $handler->handle(updateCommand('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f')))->toThrow(CustomerNotFoundException::class)
        ->and($audit->updated)->toBeEmpty();
});
