<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeCustomerCvus;
use Tests\Fakes\Fees\FakeCustomerEmails;
use Tests\Fakes\Fees\FakeCustomerStatus;
use Tests\Fakes\Fees\FakeFeeRepository;
use ValorePay\Fees\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Fees\Application\ListCustomerFees\ListCustomerFeesCommand;
use ValorePay\Fees\Application\ListCustomerFees\ListCustomerFeesHandler;
use ValorePay\Fees\Application\ListFees\ListFeesHandler;

it('throws customer not found when the customer does not exist', function (): void {
    $customers = new FakeCustomerStatus;
    $handler = new ListCustomerFeesHandler(
        new ListFeesHandler(new FakeFeeRepository, new FakeCustomerEmails, $customers, new FakeCustomerCvus),
        $customers,
    );

    expect(fn () => $handler->handle(new ListCustomerFeesCommand('missing-customer', 1, 20)))
        ->toThrow(CustomerNotFoundException::class);
});
