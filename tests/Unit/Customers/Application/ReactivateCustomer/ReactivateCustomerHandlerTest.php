<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAccounts;
use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerFees;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\ReactivateCustomer\ReactivateCustomerCommand;
use ValorePay\Customers\Application\ReactivateCustomer\ReactivateCustomerHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function reactivationCommand(string $customerId = FakeCustomerRepository::NEXT_ID): ReactivateCustomerCommand
{
    return new ReactivateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        customerId: $customerId,
    );
}

function customersForReactivation(): FakeCustomerRepository
{
    $customers = new FakeCustomerRepository;
    $customers->transactions = new FakeTransactionManager;
    $customers->save(Customer::register(
        new CustomerId(FakeCustomerRepository::NEXT_ID),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    )->activate(new DateTimeImmutable('2026-11-06 12:00:00'))->deactivate(new DateTimeImmutable('2026-11-07 12:00:00')));

    return $customers;
}

it('reactivates the customer under a row lock and records it', function (): void {
    $customers = customersForReactivation();
    $audit = new FakeCustomerAuditTrail;

    $customer = (new ReactivateCustomerHandler($customers, $audit, $customers->transactions, new FakeCustomerFees($customers->transactions), new FakeCustomerAccounts))->handle(reactivationCommand());

    expect($customers->saved[0]->deletedAt())->toBeNull()
        ->and($customers->saved[0]->active())->toBeTrue()
        ->and($customers->saved[0]->transfer())->toBeTrue()
        ->and($customer)->toBe($customers->saved[0])
        ->and($customers->lockedLoads)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'inTransaction' => true]])
        ->and($audit->reactivated)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]]);
});

it('reactivates the customer fees inside the same transaction', function (): void {
    $customers = customersForReactivation();
    $fees = new FakeCustomerFees($customers->transactions);

    (new ReactivateCustomerHandler($customers, new FakeCustomerAuditTrail, $customers->transactions, $fees, new FakeCustomerAccounts))->handle(reactivationCommand());

    expect($fees->reactivated)->toBe([[
        'customerId' => FakeCustomerRepository::NEXT_ID,
        'adminId' => 'admin-1',
        'ipAddress' => '203.0.113.10',
        'inTransaction' => true,
    ]])->and($fees->deactivated)->toBe([]);
});

it('rejects an unknown customer without recording anything', function (): void {
    $customers = customersForReactivation();
    $audit = new FakeCustomerAuditTrail;
    $handler = new ReactivateCustomerHandler($customers, $audit, $customers->transactions, new FakeCustomerFees($customers->transactions), new FakeCustomerAccounts);

    expect(fn () => $handler->handle(reactivationCommand('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f')))->toThrow(CustomerNotFoundException::class)
        ->and($audit->reactivated)->toBeEmpty();
});
