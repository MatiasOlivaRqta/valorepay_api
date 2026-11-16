<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeCustomerCvus;
use Tests\Fakes\Fees\FakeCustomerEmails;
use Tests\Fakes\Fees\FakeCustomerStatus;
use Tests\Fakes\Fees\FakeFeeRepository;
use ValorePay\Fees\Application\ListFees\ListFeesCommand;
use ValorePay\Fees\Application\ListFees\ListFeesHandler;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeFilters;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

function listedFee(string $id, ?string $customerId): Fee
{
    return new Fee(
        new FeeId($id),
        new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000)),
        'admin-1',
        $customerId,
        null,
        true,
    );
}

function listFeesHandler(FakeFeeRepository $fees, FakeCustomerEmails $emails, ?FakeCustomerStatus $status = null): ListFeesHandler
{
    return new ListFeesHandler($fees, $emails, $status ?? new FakeCustomerStatus, new FakeCustomerCvus);
}

it('tells whether the customer of each customer fee is active, asking once per page, and null for default fees', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(listedFee('fee-1', 'customer-active'));
    $fees->save(listedFee('fee-2', 'customer-inactive'));
    $fees->save(listedFee('fee-3', 'customer-active'));
    $fees->save(listedFee('fee-4', null));
    $status = new FakeCustomerStatus(['customer-active']);

    $page = listFeesHandler($fees, new FakeCustomerEmails, $status)->handle(new ListFeesCommand(1, 20, new FeeFilters));

    expect($page->items[0]->customerActive)->toBeTrue()
        ->and($page->items[1]->customerActive)->toBeFalse()
        ->and($page->items[2]->customerActive)->toBeTrue()
        ->and($page->items[3]->customerActive)->toBeNull()
        ->and($status->activeIdsRequests)->toHaveCount(1)
        ->and($status->activeIdsRequests[0])->toEqualCanonicalizing(['customer-active', 'customer-inactive']);
});

it('does not ask for customer status when the page has only default fees', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(listedFee('fee-1', null));
    $status = new FakeCustomerStatus;

    listFeesHandler($fees, new FakeCustomerEmails, $status)->handle(new ListFeesCommand(1, 20, new FeeFilters));

    expect($status->activeIdsRequests)->toBe([]);
});

it('adds the customer email to customer fees and leaves it null for default fees', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(listedFee('fee-1', 'customer-1'));
    $fees->save(listedFee('fee-2', null));
    $emails = new FakeCustomerEmails(['customer-1' => 'ana@valorepay.test']);

    $page = listFeesHandler($fees, $emails)->handle(new ListFeesCommand(1, 20, new FeeFilters));

    expect($page->items)->toHaveCount(2)
        ->and($page->items[0]->fee->id()->value)->toBe('fee-1')
        ->and($page->items[0]->customerEmail)->toBe('ana@valorepay.test')
        ->and($page->items[1]->customerEmail)->toBeNull()
        ->and($page->total)->toBe(2);
});

it('asks for the emails once per page, only for customer fees', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(listedFee('fee-1', 'customer-1'));
    $fees->save(listedFee('fee-2', 'customer-2'));
    $fees->save(listedFee('fee-3', 'customer-1'));
    $fees->save(listedFee('fee-4', null));
    $emails = new FakeCustomerEmails;

    listFeesHandler($fees, $emails)->handle(new ListFeesCommand(1, 20, new FeeFilters));

    expect($emails->requests)->toHaveCount(1)
        ->and($emails->requests[0])->toEqualCanonicalizing(['customer-1', 'customer-2']);
});

it('does not ask for emails when the page has only default fees', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(listedFee('fee-1', null));
    $emails = new FakeCustomerEmails;

    listFeesHandler($fees, $emails)->handle(new ListFeesCommand(1, 20, new FeeFilters));

    expect($emails->requests)->toBe([]);
});
