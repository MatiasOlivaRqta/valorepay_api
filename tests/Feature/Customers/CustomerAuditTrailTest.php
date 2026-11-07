<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Infrastructure\Audit\AuditTrail;

uses(RefreshDatabase::class);

it('records the customer creation in the audit log', function (): void {
    $customer = Customer::register(
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        'acme@valorepay.test',
        new CustomerProfile(CustomerType::Business, 'Acme', null, null, null, null, false),
    );

    app(AuditTrail::class)->recordCustomerCreated('5c1e7f0a-8f4b-4a53-9f53-7d0c7f0d2b11', '203.0.113.10', $customer);

    $this->assertDatabaseHas('audit_system', [
        'actor_type' => 'admin',
        'actor_id' => '5c1e7f0a-8f4b-4a53-9f53-7d0c7f0d2b11',
        'action' => 'customer_created',
        'ip_address' => '203.0.113.10',
        'target_type' => 'customer',
        'target_id' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11',
    ]);
});
