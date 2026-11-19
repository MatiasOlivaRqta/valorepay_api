<?php

declare(strict_types=1);

use Tests\Fakes\Customers\FakeClientTokens;
use Tests\Fakes\Customers\FakeCustomerAuditTrail;
use ValorePay\Customers\Application\LogOut\LogOutCommand;
use ValorePay\Customers\Application\LogOut\LogOutHandler;

beforeEach(function (): void {
    $this->tokens = new FakeClientTokens;
    $this->auditTrail = new FakeCustomerAuditTrail;
    $this->handler = new LogOutHandler($this->tokens, $this->auditTrail);
});

it('revokes all the tokens of the customer', function (): void {
    $this->handler->handle(new LogOutCommand('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11', '203.0.113.7'));

    expect($this->tokens->revokedAllFor)->toBe(['0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11']);
});

it('records the logout in the audit trail with the IP', function (): void {
    $this->handler->handle(new LogOutCommand('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11', '203.0.113.7'));

    expect($this->auditTrail->loggedOut)->toBe([
        ['customerId' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11', 'ipAddress' => '203.0.113.7'],
    ]);
});
