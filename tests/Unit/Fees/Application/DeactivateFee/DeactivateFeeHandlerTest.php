<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use Tests\Fakes\Fees\FakeTwoFactorConfirmation;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Fees\Application\DeactivateFee\DeactivateFeeCommand;
use ValorePay\Fees\Application\DeactivateFee\DeactivateFeeHandler;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

const DEACTIVATED_FEE_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e55';

function feesWithOneFeeToDeactivate(): FakeFeeRepository
{
    $fees = new FakeFeeRepository;
    $fees->save(Fee::createDefault(
        new FeeId(DEACTIVATED_FEE_ID),
        new FeeTerms(FeeType::Withdrawal, FeeMethod::Qr, new FeePercentage(150), new FixedFee(1000)),
        'admin-creator',
    ));

    return $fees;
}

it('deactivates the fee after confirming the code and audits the old and new state', function (): void {
    $fees = feesWithOneFeeToDeactivate();
    $audit = new FakeFeeAuditTrail;
    $confirmation = new FakeTwoFactorConfirmation;

    $fee = (new DeactivateFeeHandler($fees, $audit, $confirmation))
        ->handle(new DeactivateFeeCommand('admin-1', '203.0.113.10', DEACTIVATED_FEE_ID, '123456'));

    expect($fee->isActive())->toBeFalse()
        ->and($fees->findById(new FeeId(DEACTIVATED_FEE_ID))?->isActive())->toBeFalse()
        ->and($confirmation->confirmed)->toBe([['adminId' => 'admin-1', 'code' => '123456']])
        ->and($audit->deactivations)->toHaveCount(1)
        ->and($audit->deactivations[0]['adminId'])->toBe('admin-1')
        ->and($audit->deactivations[0]['ipAddress'])->toBe('203.0.113.10')
        ->and($audit->deactivations[0]['before']['active'])->toBeTrue()
        ->and($audit->deactivations[0]['after']['active'])->toBeFalse();
});

it('leaves the fee active and records nothing when the code is invalid', function (): void {
    $fees = feesWithOneFeeToDeactivate();
    $audit = new FakeFeeAuditTrail;

    expect(fn () => (new DeactivateFeeHandler($fees, $audit, new FakeTwoFactorConfirmation))
        ->handle(new DeactivateFeeCommand('admin-1', '203.0.113.10', DEACTIVATED_FEE_ID, '000000')))
        ->toThrow(InvalidTwoFactorCodeException::class)
        ->and($fees->findById(new FeeId(DEACTIVATED_FEE_ID))?->isActive())->toBeTrue()
        ->and($audit->deactivations)->toBe([]);
});

it('rejects an unknown fee', function (): void {
    $audit = new FakeFeeAuditTrail;

    expect(fn () => (new DeactivateFeeHandler(new FakeFeeRepository, $audit, new FakeTwoFactorConfirmation))
        ->handle(new DeactivateFeeCommand('admin-1', '203.0.113.10', '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e99', '123456')))
        ->toThrow(FeeNotFoundException::class)
        ->and($audit->deactivations)->toBe([]);
});
