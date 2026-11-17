<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeCustomerCvus;
use Tests\Fakes\Fees\FakeCustomerStatus;
use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use Tests\Fakes\Fees\FakeTwoFactorConfirmation;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\UpdateFee\UpdateFeeCommand;
use ValorePay\Fees\Application\UpdateFee\UpdateFeeHandler;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

const EDITED_FEE_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e44';
const OTHER_EDITED_FEE_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e45';

function feesWithOneActiveFee(): FakeFeeRepository
{
    $fees = new FakeFeeRepository;
    $fees->save(Fee::createDefault(
        new FeeId(EDITED_FEE_ID),
        new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000)),
        'admin-creator',
    ));

    return $fees;
}

function editedTerms(FeeType $type = FeeType::Deposit, FeeMethod $method = FeeMethod::Cvu): FeeTerms
{
    return new FeeTerms($type, $method, new FeePercentage(275), new FixedFee(50));
}

function updateFeeCommand(
    string $feeId = EDITED_FEE_ID,
    string $code = '123456',
    ?FeeTerms $terms = null,
    ?string $customerId = null,
    ?string $cvuId = null,
): UpdateFeeCommand {
    return new UpdateFeeCommand('admin-1', '203.0.113.10', $feeId, $terms ?? editedTerms(), $customerId, $cvuId, $code);
}

function updateFeeHandler(
    FakeFeeRepository $fees,
    FakeFeeAuditTrail $audit,
    FakeTwoFactorConfirmation $confirmation = new FakeTwoFactorConfirmation,
    FakeCustomerCvus $cvus = new FakeCustomerCvus,
): UpdateFeeHandler {
    return new UpdateFeeHandler($fees, $audit, $confirmation, new FakeCustomerStatus(['customer-active', 'customer-other']), $cvus);
}

it('changes the fee terms after confirming the code and audits the old and new values', function (): void {
    $fees = feesWithOneActiveFee();
    $audit = new FakeFeeAuditTrail;
    $confirmation = new FakeTwoFactorConfirmation;

    $fee = updateFeeHandler($fees, $audit, $confirmation)->handle(updateFeeCommand());

    expect($fee->terms()->percentage->basisPoints)->toBe(275)
        ->and($fee->terms()->fixedFee->cents)->toBe(50)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->terms()->percentage->basisPoints)->toBe(275)
        ->and($confirmation->confirmed)->toBe([['adminId' => 'admin-1', 'code' => '123456']])
        ->and($audit->updates)->toHaveCount(1)
        ->and($audit->updates[0]['adminId'])->toBe('admin-1')
        ->and($audit->updates[0]['ipAddress'])->toBe('203.0.113.10')
        ->and($audit->updates[0]['before']['fee_percentage'])->toBe(150)
        ->and($audit->updates[0]['before']['fee_fix'])->toBe(1000)
        ->and($audit->updates[0]['after']['fee_percentage'])->toBe(275)
        ->and($audit->updates[0]['after']['fee_fix'])->toBe(50);
});

it('leaves the fee unchanged and records nothing when the code is invalid', function (): void {
    $fees = feesWithOneActiveFee();
    $audit = new FakeFeeAuditTrail;

    expect(fn () => updateFeeHandler($fees, $audit)->handle(updateFeeCommand(code: '000000')))
        ->toThrow(InvalidTwoFactorCodeException::class)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->terms()->percentage->basisPoints)->toBe(150)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->terms()->fixedFee->cents)->toBe(1000)
        ->and($audit->updates)->toBe([]);
});

it('rejects an unknown fee', function (): void {
    $audit = new FakeFeeAuditTrail;

    expect(fn () => updateFeeHandler(new FakeFeeRepository, $audit)
        ->handle(updateFeeCommand(feeId: '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e99')))
        ->toThrow(FeeNotFoundException::class)
        ->and($audit->updates)->toBe([]);
});

it('moves the fee to another customer, account, type and method and audits before and after', function (): void {
    $fees = feesWithOneActiveFee();
    $audit = new FakeFeeAuditTrail;
    $cvus = new FakeCustomerCvus(['cvu-1' => 'customer-active']);

    updateFeeHandler($fees, $audit, cvus: $cvus)->handle(updateFeeCommand(
        terms: editedTerms(FeeType::Withdrawal, FeeMethod::Qr),
        customerId: 'customer-active',
        cvuId: 'cvu-1',
    ));

    $saved = $fees->findById(new FeeId(EDITED_FEE_ID));
    expect($saved?->customerId())->toBe('customer-active')
        ->and($saved?->cvuId())->toBe('cvu-1')
        ->and($saved?->terms()->type)->toBe(FeeType::Withdrawal)
        ->and($saved?->terms()->method)->toBe(FeeMethod::Qr)
        ->and($audit->updates[0]['before']['customer_id'])->toBeNull()
        ->and($audit->updates[0]['before']['cvu_id'])->toBeNull()
        ->and($audit->updates[0]['before']['type'])->toBe('DEP')
        ->and($audit->updates[0]['before']['method'])->toBe('cvu')
        ->and($audit->updates[0]['after']['customer_id'])->toBe('customer-active')
        ->and($audit->updates[0]['after']['cvu_id'])->toBe('cvu-1')
        ->and($audit->updates[0]['after']['type'])->toBe('WDW')
        ->and($audit->updates[0]['after']['method'])->toBe('qr');
});

it('rejects a combination that another active fee already has', function (): void {
    $fees = feesWithOneActiveFee();
    $fees->save(Fee::createForCustomer(new FeeId(OTHER_EDITED_FEE_ID), editedTerms(FeeType::Withdrawal), 'admin-creator', 'customer-active'));
    $audit = new FakeFeeAuditTrail;

    expect(fn () => updateFeeHandler($fees, $audit)->handle(updateFeeCommand(
        terms: editedTerms(FeeType::Withdrawal),
        customerId: 'customer-active',
    )))
        ->toThrow(ActiveFeeAlreadyExistsException::class)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->customerId())->toBeNull()
        ->and($audit->updates)->toBe([]);
});

it('allows saving the fee with its own current combination', function (): void {
    $fees = feesWithOneActiveFee();

    $fee = updateFeeHandler($fees, new FakeFeeAuditTrail)->handle(updateFeeCommand());

    expect($fee->terms()->percentage->basisPoints)->toBe(275)
        ->and($fee->customerId())->toBeNull();
});

it('rejects an inactive customer', function (): void {
    $fees = feesWithOneActiveFee();
    $audit = new FakeFeeAuditTrail;

    expect(fn () => updateFeeHandler($fees, $audit)->handle(updateFeeCommand(customerId: 'customer-inactive')))
        ->toThrow(CustomerNotEligibleException::class)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->customerId())->toBeNull()
        ->and($audit->updates)->toBe([]);
});

it('rejects an account that is not active for the customer', function (): void {
    $fees = feesWithOneActiveFee();
    $audit = new FakeFeeAuditTrail;
    $cvus = new FakeCustomerCvus(['cvu-1' => 'customer-other']);

    expect(fn () => updateFeeHandler($fees, $audit, cvus: $cvus)->handle(updateFeeCommand(customerId: 'customer-active', cvuId: 'cvu-1')))
        ->toThrow(CvuNotAvailableForFeeException::class)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->cvuId())->toBeNull()
        ->and($audit->updates)->toBe([]);
});
