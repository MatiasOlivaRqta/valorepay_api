<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeCustomerAccounts;
use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use Tests\Fakes\Customers\FakeCustomerFees;
use Tests\Fakes\Customers\FakeCustomerRepository;
use Tests\Fakes\Customers\FakeTransactionManager;
use ValorePay\Customers\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Customers\Application\DeactivateCustomer\CvuFate;
use ValorePay\Customers\Application\DeactivateCustomer\DeactivateCustomerCommand;
use ValorePay\Customers\Application\DeactivateCustomer\DeactivateCustomerHandler;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;

function deactivationCommand(string $customerId = FakeCustomerRepository::NEXT_ID): DeactivateCustomerCommand
{
    return new DeactivateCustomerCommand(
        adminId: 'admin-1',
        ipAddress: '203.0.113.10',
        customerId: $customerId,
        now: new DateTimeImmutable('2026-11-07 12:00:00'),
        cvuFate: CvuFate::ReceiveOnly,
        code: null,
    );
}

function customersForDeactivation(): FakeCustomerRepository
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

it('deactivates the customer under a row lock and records it', function (): void {
    $customers = customersForDeactivation();
    $audit = new FakeCustomerAuditTrail;

    $customer = (new DeactivateCustomerHandler($customers, $audit, $customers->transactions, new FakeCustomerFees($customers->transactions), new FakeCustomerAccounts, deactivationConfirmation()))->handle(deactivationCommand());

    expect($customers->saved[0]->deletedAt())->toEqual(new DateTimeImmutable('2026-11-07 12:00:00'))
        ->and($customer)->toBe($customers->saved[0])
        ->and($customers->lockedLoads)->toBe([['id' => FakeCustomerRepository::NEXT_ID, 'inTransaction' => true]])
        ->and($audit->deactivated)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'customerId' => FakeCustomerRepository::NEXT_ID]]);
});

it('deactivates the customer fees inside the same transaction', function (): void {
    $customers = customersForDeactivation();
    $fees = new FakeCustomerFees($customers->transactions);

    (new DeactivateCustomerHandler($customers, new FakeCustomerAuditTrail, $customers->transactions, $fees, new FakeCustomerAccounts, deactivationConfirmation()))->handle(deactivationCommand());

    expect($fees->deactivated)->toBe([[
        'customerId' => FakeCustomerRepository::NEXT_ID,
        'adminId' => 'admin-1',
        'ipAddress' => '203.0.113.10',
        'inTransaction' => true,
    ]])->and($fees->reactivated)->toBe([]);
});

it('rejects an unknown customer without recording anything', function (): void {
    $customers = customersForDeactivation();
    $audit = new FakeCustomerAuditTrail;
    $handler = new DeactivateCustomerHandler($customers, $audit, $customers->transactions, new FakeCustomerFees($customers->transactions), new FakeCustomerAccounts, deactivationConfirmation());

    expect(fn () => $handler->handle(deactivationCommand('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f')))->toThrow(CustomerNotFoundException::class)
        ->and($audit->deactivated)->toBeEmpty();
});

function deactivationConfirmation(): TwoFactorConfirmationInterface
{
    return new class implements TwoFactorConfirmationInterface
    {
        public function confirm(string $adminId, string $code): void {}
    };
}
