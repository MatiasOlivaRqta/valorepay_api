<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use ValorePay\Customers\Infrastructure\Audit\AuditTrail;

uses(RefreshDatabase::class);

it('records the customer creation in the audit log', function (): void {
    app(AuditTrail::class)->recordCustomerCreated('5c1e7f0a-8f4b-4a53-9f53-7d0c7f0d2b11', '203.0.113.10');

    $this->assertDatabaseHas('audit_system', [
        'actor_type' => 'admin',
        'actor_id' => '5c1e7f0a-8f4b-4a53-9f53-7d0c7f0d2b11',
        'action' => 'customer_created',
        'ip_address' => '203.0.113.10',
    ]);
});
