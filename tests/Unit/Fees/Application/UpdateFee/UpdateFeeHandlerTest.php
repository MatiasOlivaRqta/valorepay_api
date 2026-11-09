<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use Tests\Fakes\Fees\FakeTwoFactorConfirmation;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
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

function updateFeeCommand(string $feeId = EDITED_FEE_ID, string $code = '123456'): UpdateFeeCommand
{
    return new UpdateFeeCommand('admin-1', '203.0.113.10', $feeId, new FeePercentage(275), new FixedFee(50), $code);
}

it('changes the fee terms after confirming the code and audits the old and new values', function (): void {
    $fees = feesWithOneActiveFee();
    $audit = new FakeFeeAuditTrail;
    $confirmation = new FakeTwoFactorConfirmation;

    $fee = (new UpdateFeeHandler($fees, $audit, $confirmation))->handle(updateFeeCommand());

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

    expect(fn () => (new UpdateFeeHandler($fees, $audit, new FakeTwoFactorConfirmation))->handle(updateFeeCommand(code: '000000')))
        ->toThrow(InvalidTwoFactorCodeException::class)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->terms()->percentage->basisPoints)->toBe(150)
        ->and($fees->findById(new FeeId(EDITED_FEE_ID))?->terms()->fixedFee->cents)->toBe(1000)
        ->and($audit->updates)->toBe([]);
});

it('rejects an unknown fee', function (): void {
    $audit = new FakeFeeAuditTrail;

    expect(fn () => (new UpdateFeeHandler(new FakeFeeRepository, $audit, new FakeTwoFactorConfirmation))
        ->handle(updateFeeCommand(feeId: '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e99')))
        ->toThrow(FeeNotFoundException::class)
        ->and($audit->updates)->toBe([]);
});
