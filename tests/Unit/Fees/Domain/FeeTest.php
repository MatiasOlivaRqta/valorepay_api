<?php

declare(strict_types=1);

use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

it('creates an active default fee requested by the admin', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));

    $fee = Fee::createDefault(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1');

    expect($fee->id()->value)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22')
        ->and($fee->customerId())->toBeNull()
        ->and($fee->cvuId())->toBeNull()
        ->and($fee->terms())->toEqual($terms)
        ->and($fee->isActive())->toBeTrue()
        ->and($fee->requestedBy())->toBe('admin-1');
});

it('allows a fee with zero percentage and zero fixed amount', function (): void {
    $terms = new FeeTerms(FeeType::Withdrawal, FeeMethod::Qr, new FeePercentage(0), new FixedFee(0));

    $fee = Fee::createDefault(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1');

    expect($fee->terms()->percentage->basisPoints)->toBe(0)
        ->and($fee->terms()->fixedFee->cents)->toBe(0);
});
