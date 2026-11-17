<?php

declare(strict_types=1);

use ValorePay\Fees\Domain\Fee\Exceptions\FeeAccountWithoutCustomerException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyInactiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotDeactivatedWithCustomerException;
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

it('changes the percentage and fixed amount of an active fee', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = Fee::createDefault(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1');

    $fee->changeTerms(new FeePercentage(275), new FixedFee(50));

    expect($fee->terms()->percentage->basisPoints)->toBe(275)
        ->and($fee->terms()->fixedFee->cents)->toBe(50)
        ->and($fee->terms()->type)->toBe(FeeType::Deposit)
        ->and($fee->terms()->method)->toBe(FeeMethod::Cvu)
        ->and($fee->isActive())->toBeTrue();
});

it('rejects changing the terms of an inactive fee', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = new Fee(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', null, null, false);

    expect(fn () => $fee->changeTerms(new FeePercentage(275), new FixedFee(50)))
        ->toThrow(FeeNotActiveException::class)
        ->and($fee->terms()->percentage->basisPoints)->toBe(150)
        ->and($fee->terms()->fixedFee->cents)->toBe(1000);
});

it('deactivates an active fee and keeps its terms', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = Fee::createDefault(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1');

    $fee->deactivate();

    expect($fee->isActive())->toBeFalse()
        ->and($fee->terms())->toEqual($terms);
});

it('rejects deactivating a fee that is already inactive', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = new Fee(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', null, null, false);

    expect(fn () => $fee->deactivate())->toThrow(FeeAlreadyInactiveException::class)
        ->and($fee->isActive())->toBeFalse();
});

it('reactivates an inactive fee and keeps its terms', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = new Fee(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1', null, false);

    $fee->reactivate();

    expect($fee->isActive())->toBeTrue()
        ->and($fee->terms())->toEqual($terms)
        ->and($fee->customerId())->toBe('customer-1');
});

it('rejects reactivating a fee that is already active', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = Fee::createDefault(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1');

    expect(fn () => $fee->reactivate())->toThrow(FeeAlreadyActiveException::class)
        ->and($fee->isActive())->toBeTrue();
});

it('deactivates a fee with its customer and marks it', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = Fee::createForCustomer(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1');

    $fee->deactivateWithCustomer();

    expect($fee->isActive())->toBeFalse()
        ->and($fee->isDeactivatedWithCustomer())->toBeTrue()
        ->and($fee->auditSnapshot()['deactivated_with_customer'])->toBeTrue();
});

it('rejects deactivating with the customer a fee that is already inactive', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = new Fee(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1', null, false);

    expect(fn () => $fee->deactivateWithCustomer())->toThrow(FeeAlreadyInactiveException::class)
        ->and($fee->isDeactivatedWithCustomer())->toBeFalse();
});

it('reactivates with its customer a fee that was deactivated with the customer and clears the mark', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = Fee::createForCustomer(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1');
    $fee->deactivateWithCustomer();

    $fee->reactivateWithCustomer();

    expect($fee->isActive())->toBeTrue()
        ->and($fee->isDeactivatedWithCustomer())->toBeFalse();
});

it('rejects reactivating with the customer a fee that was not deactivated with the customer', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = new Fee(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1', null, false);

    expect(fn () => $fee->reactivateWithCustomer())->toThrow(FeeNotDeactivatedWithCustomerException::class)
        ->and($fee->isActive())->toBeFalse();
});

it('reassigns the terms, customer and account of an active fee', function (): void {
    $fee = Fee::createDefault(
        new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'),
        new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000)),
        'admin-1',
    );
    $terms = new FeeTerms(FeeType::Withdrawal, FeeMethod::Qr, new FeePercentage(275), new FixedFee(50));

    $fee->reassign($terms, 'customer-1', 'cvu-1');

    expect($fee->terms())->toEqual($terms)
        ->and($fee->customerId())->toBe('customer-1')
        ->and($fee->cvuId())->toBe('cvu-1')
        ->and($fee->isActive())->toBeTrue();
});

it('rejects reassigning an inactive fee', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = new Fee(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1', null, false);

    expect(fn () => $fee->reassign($terms, null, null))
        ->toThrow(FeeNotActiveException::class)
        ->and($fee->customerId())->toBe('customer-1');
});

it('rejects an account without a customer', function (): void {
    $terms = new FeeTerms(FeeType::Deposit, FeeMethod::Cvu, new FeePercentage(150), new FixedFee(1000));
    $fee = Fee::createForCustomer(new FeeId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e22'), $terms, 'admin-1', 'customer-1');

    expect(fn () => $fee->reassign($terms, null, 'cvu-1'))
        ->toThrow(FeeAccountWithoutCustomerException::class)
        ->and($fee->customerId())->toBe('customer-1')
        ->and($fee->cvuId())->toBeNull();
});
