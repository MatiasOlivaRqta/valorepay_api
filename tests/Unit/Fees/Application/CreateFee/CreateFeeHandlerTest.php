<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use ValorePay\Fees\Application\CreateFee\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\CreateFee\CreateFeeCommand;
use ValorePay\Fees\Application\CreateFee\CreateFeeHandler;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

function depositCvuTerms(): FeeTerms
{
    return new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
}

it('saves the default fee and records the audit entry', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;

    $fee = (new CreateFeeHandler($fees, $audit))->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms()));

    expect($fees->saved)->toHaveCount(1)
        ->and($fees->saved[0])->toBe($fee)
        ->and($fee->id()->value)->toBe(FakeFeeRepository::NEXT_ID)
        ->and($fee->requestedBy())->toBe('admin-1')
        ->and($audit->recorded)->toBe([['adminId' => 'admin-1', 'ipAddress' => '203.0.113.10', 'feeId' => FakeFeeRepository::NEXT_ID]]);
});

it('rejects a second active default fee for the same type and method', function (): void {
    $fees = new FakeFeeRepository;
    $audit = new FakeFeeAuditTrail;
    $handler = new CreateFeeHandler($fees, $audit);
    $handler->handle(new CreateFeeCommand('admin-1', '203.0.113.10', depositCvuTerms()));

    expect(fn () => $handler->handle(new CreateFeeCommand('admin-2', '203.0.113.11', depositCvuTerms())))
        ->toThrow(ActiveFeeAlreadyExistsException::class);
    expect($fees->saved)->toHaveCount(1)
        ->and($audit->recorded)->toHaveCount(1);
});
