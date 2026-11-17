<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeCustomerCvus;
use Tests\Fakes\Fees\FakeCustomerStatus;
use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\ReactivateFee\ReactivateFeeCommand;
use ValorePay\Fees\Application\ReactivateFee\ReactivateFeeHandler;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

const REACTIVATED_FEE_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e66';
const OTHER_FEE_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e67';

function reactivationFee(string $id, ?string $customerId, bool $active, ?string $cvuId = null): Fee
{
    return new Fee(
        new FeeId($id),
        new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000)),
        'admin-creator',
        $customerId,
        $cvuId,
        $active,
    );
}

function reactivateFee(FakeFeeRepository $fees, FakeFeeAuditTrail $audit, string $feeId = REACTIVATED_FEE_ID, FakeCustomerCvus $cvus = new FakeCustomerCvus): Fee
{
    return (new ReactivateFeeHandler($fees, $audit, new FakeCustomerStatus(['customer-active']), $cvus))
        ->handle(new ReactivateFeeCommand('admin-1', '203.0.113.10', $feeId));
}

it('reactivates the fee and audits the old and new state', function (?string $customerId): void {
    $fees = new FakeFeeRepository;
    $fees->save(reactivationFee(REACTIVATED_FEE_ID, $customerId, active: false));
    $audit = new FakeFeeAuditTrail;

    $fee = reactivateFee($fees, $audit);

    expect($fee->isActive())->toBeTrue()
        ->and($fees->findById(new FeeId(REACTIVATED_FEE_ID))?->isActive())->toBeTrue()
        ->and($audit->reactivations)->toHaveCount(1)
        ->and($audit->reactivations[0]['adminId'])->toBe('admin-1')
        ->and($audit->reactivations[0]['ipAddress'])->toBe('203.0.113.10')
        ->and($audit->reactivations[0]['before']['active'])->toBeFalse()
        ->and($audit->reactivations[0]['after']['active'])->toBeTrue();
})->with([
    'default fee' => [null],
    'fee of an active customer' => ['customer-active'],
]);

it('rejects reactivating when another active fee exists for the same customer, type and method', function (?string $customerId): void {
    $fees = new FakeFeeRepository;
    $fees->save(reactivationFee(REACTIVATED_FEE_ID, $customerId, active: false));
    $fees->save(reactivationFee(OTHER_FEE_ID, $customerId, active: true));
    $audit = new FakeFeeAuditTrail;

    expect(fn () => reactivateFee($fees, $audit))->toThrow(ActiveFeeAlreadyExistsException::class)
        ->and($fees->findById(new FeeId(REACTIVATED_FEE_ID))?->isActive())->toBeFalse()
        ->and($audit->reactivations)->toBe([]);
})->with([
    'default fee' => [null],
    'fee of an active customer' => ['customer-active'],
]);

it('rejects reactivating the fee of a customer that is not active', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(reactivationFee(REACTIVATED_FEE_ID, 'customer-inactive', active: false));
    $audit = new FakeFeeAuditTrail;

    expect(fn () => reactivateFee($fees, $audit))->toThrow(CustomerNotEligibleException::class)
        ->and($fees->findById(new FeeId(REACTIVATED_FEE_ID))?->isActive())->toBeFalse()
        ->and($audit->reactivations)->toBe([]);
});

it('rejects reactivating a fee that is already active', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(reactivationFee(REACTIVATED_FEE_ID, null, active: true));
    $audit = new FakeFeeAuditTrail;

    expect(fn () => reactivateFee($fees, $audit))->toThrow(FeeAlreadyActiveException::class)
        ->and($audit->reactivations)->toBe([]);
});

it('rejects an unknown fee', function (): void {
    $audit = new FakeFeeAuditTrail;

    expect(fn () => reactivateFee(new FakeFeeRepository, $audit, '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e99'))
        ->toThrow(FeeNotFoundException::class)
        ->and($audit->reactivations)->toBe([]);
});

it('rejects reactivating an account fee whose cvu is not active', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(reactivationFee(REACTIVATED_FEE_ID, 'customer-active', active: false, cvuId: 'cvu-closed'));
    $audit = new FakeFeeAuditTrail;

    expect(fn () => reactivateFee($fees, $audit, REACTIVATED_FEE_ID, new FakeCustomerCvus))
        ->toThrow(CvuNotAvailableForFeeException::class)
        ->and($fees->findById(new FeeId(REACTIVATED_FEE_ID))?->isActive())->toBeFalse()
        ->and($audit->reactivations)->toBe([]);
});

it('reactivates an account fee whose cvu is still active', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(reactivationFee(REACTIVATED_FEE_ID, 'customer-active', active: false, cvuId: 'cvu-active'));
    $audit = new FakeFeeAuditTrail;

    $fee = reactivateFee($fees, $audit, REACTIVATED_FEE_ID, new FakeCustomerCvus(['cvu-active' => 'customer-active']));

    expect($fee->isActive())->toBeTrue()
        ->and($audit->reactivations)->toHaveCount(1);
});
