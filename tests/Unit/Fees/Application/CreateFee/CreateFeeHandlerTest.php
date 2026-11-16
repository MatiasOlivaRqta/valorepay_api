<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeCustomerCvus;
use Tests\Fakes\Fees\FakeCustomerStatus;
use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use ValorePay\Fees\Application\CreateFee\CreateFeeCommand;
use ValorePay\Fees\Application\CreateFee\CreateFeeHandler;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

const ACTIVE_CUSTOMER_ID = 'customer-active';
const ACTIVE_CVU_ID = 'cvu-active';

function depositCvuTerms(): FeeTerms
{
    return new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
}

function createFeeHandler(FakeFeeRepository $fees, FakeFeeAuditTrail $audit): CreateFeeHandler
{
    return new CreateFeeHandler($fees, $audit, new FakeCustomerStatus([ACTIVE_CUSTOMER_ID]), new FakeCustomerCvus([ACTIVE_CVU_ID => ACTIVE_CUSTOMER_ID]));
}

it('saves the default fee and records the audit entry', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;

    $fee = createFeeHandler($fees, $audit)->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms()));

    expect($fees->saved)->toHaveCount(1)
        ->and($fees->saved[0])->toBe($fee)
        ->and($fee->id()->value)->toBe(FakeFeeRepository::NEXT_ID)
        ->and($fee->customerId())->toBeNull()
        ->and($fee->requestedBy())->toBe('admin-1')
        ->and($audit->recorded)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'feeId' => FakeFeeRepository::NEXT_ID]]);
});

it('rejects a second active default fee for the same type and method', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;
    $handler = createFeeHandler($fees, $audit);
    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms()));

    expect(fn () => $handler->handle(new CreateFeeCommand('admin-2', '203.0.113.11', depositCvuTerms())))
        ->toThrow(ActiveFeeAlreadyExistsException::class);
    expect($fees->saved)->toHaveCount(1)
        ->and($audit->recorded)->toHaveCount(1);
});

it('saves an active fee for an active customer and records the audit entry', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;

    $fee = createFeeHandler($fees, $audit)->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID));

    expect($fees->saved)->toHaveCount(1)
        ->and($fee->customerId())->toBe(ACTIVE_CUSTOMER_ID)
        ->and($fee->cvuId())->toBeNull()
        ->and($fee->isActive())->toBeTrue()
        ->and($audit->recorded)->toHaveCount(1);
});

it('allows a customer fee when only a default fee exists for the same type and method', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;
    $handler = createFeeHandler($fees, $audit);
    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms()));

    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID));

    expect($fees->saved)->toHaveCount(2);
});

it('rejects a second active fee for the same customer, type and method', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;
    $handler = createFeeHandler($fees, $audit);
    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID));

    expect(fn () => $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID)))
        ->toThrow(ActiveFeeAlreadyExistsException::class);
    expect($fees->saved)->toHaveCount(1);
});

it('rejects a customer that is not eligible without saving anything', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;

    expect(fn () => createFeeHandler($fees, $audit)->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), 'customer-inactive')))
        ->toThrow(CustomerNotEligibleException::class);
    expect($fees->saved)->toBe([])
        ->and($audit->recorded)->toBe([]);
});

it('creates a fee for an active account of the customer', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;

    $fee = createFeeHandler($fees, $audit)->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID, ACTIVE_CVU_ID));

    expect($fees->saved)->toHaveCount(1)
        ->and($fee->customerId())->toBe(ACTIVE_CUSTOMER_ID)
        ->and($fee->cvuId())->toBe(ACTIVE_CVU_ID)
        ->and($audit->recorded)->toHaveCount(1);
});

it('rejects a CVU that is not available for the fee', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;

    expect(fn () => createFeeHandler($fees, $audit)->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID, 'cvu-of-someone-else')))
        ->toThrow(CvuNotAvailableForFeeException::class);
    expect($fees->saved)->toBe([])
        ->and($audit->recorded)->toBe([]);
});

it('does not clash an account fee with the customer fee of the same type and method', function (): void {
    $fees = new FakeFeeRepository;
    $handler = createFeeHandler($fees, new FakeFeeAuditTrail);
    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID));

    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms(), ACTIVE_CUSTOMER_ID, ACTIVE_CVU_ID));

    expect($fees->saved)->toHaveCount(2);
});
