<?php

declare(strict_types=1);

use Tests\Fakes\Fees\FakeCustomerCvus;
use Tests\Fakes\Fees\FakeFeeAuditTrail;
use Tests\Fakes\Fees\FakeFeeRepository;
use ValorePay\Fees\Application\DeactivateCustomerFees\DeactivateCustomerFeesCommand;
use ValorePay\Fees\Application\DeactivateCustomerFees\DeactivateCustomerFeesHandler;
use ValorePay\Fees\Application\ReactivateCustomerFees\ReactivateCustomerFeesCommand;
use ValorePay\Fees\Application\ReactivateCustomerFees\ReactivateCustomerFeesHandler;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

function customerFee(string $id, ?string $customerId, bool $active, FeeMethod $method = FeeMethod::Cvu, ?string $cvuId = null): Fee
{
    return new Fee(
        new FeeId($id),
        new FeeTerms(FeeType::Deposit, $method, new FeePercentage(150), new FixedFee(1000)),
        'admin-creator',
        $customerId,
        $cvuId,
        $active,
    );
}

function feeState(FakeFeeRepository $fees, string $id): array
{
    $fee = $fees->findById(new FeeId($id));

    return ['active' => $fee?->isActive(), 'marked' => $fee?->isDeactivatedWithCustomer()];
}

it('deactivates only the active fees of the customer, marks them and audits each one', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(customerFee('fee-cvu', 'customer-1', true));
    $fees->save(customerFee('fee-qr', 'customer-1', true, FeeMethod::Qr));
    $fees->save(customerFee('fee-manually-off', 'customer-1', false, FeeMethod::Card));
    $fees->save(customerFee('fee-default', null, true));
    $fees->save(customerFee('fee-other-customer', 'customer-2', true));
    $audit = new FakeFeeAuditTrail;

    (new DeactivateCustomerFeesHandler($fees, $audit))
        ->handle(new DeactivateCustomerFeesCommand('customer-1', 'admin-1', '203.0.113.10'));

    expect(feeState($fees, 'fee-cvu'))->toBe(['active' => false, 'marked' => true])
        ->and(feeState($fees, 'fee-qr'))->toBe(['active' => false, 'marked' => true])
        ->and(feeState($fees, 'fee-manually-off'))->toBe(['active' => false, 'marked' => false])
        ->and(feeState($fees, 'fee-default'))->toBe(['active' => true, 'marked' => false])
        ->and(feeState($fees, 'fee-other-customer'))->toBe(['active' => true, 'marked' => false])
        ->and(array_column($audit->customerDriven, 'feeId'))->toEqualCanonicalizing(['fee-cvu', 'fee-qr'])
        ->and(array_unique(array_column($audit->customerDriven, 'action')))->toBe(['deactivated'])
        ->and($audit->customerDriven[0]['adminId'])->toBe('admin-1')
        ->and($audit->customerDriven[0]['ipAddress'])->toBe('203.0.113.10')
        ->and($audit->customerDriven[0]['before']['active'])->toBeTrue()
        ->and($audit->customerDriven[0]['after']['active'])->toBeFalse();
});

it('reactivates only the fees deactivated with the customer and audits each one', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(customerFee('fee-cvu', 'customer-1', true));
    $fees->save(customerFee('fee-manually-off', 'customer-1', false, FeeMethod::Card));
    $audit = new FakeFeeAuditTrail;
    (new DeactivateCustomerFeesHandler($fees, $audit))
        ->handle(new DeactivateCustomerFeesCommand('customer-1', 'admin-1', '203.0.113.10'));
    $audit->customerDriven = [];

    (new ReactivateCustomerFeesHandler($fees, $audit, new FakeCustomerCvus))
        ->handle(new ReactivateCustomerFeesCommand('customer-1', 'admin-2', '203.0.113.20'));

    expect(feeState($fees, 'fee-cvu'))->toBe(['active' => true, 'marked' => false])
        ->and(feeState($fees, 'fee-manually-off'))->toBe(['active' => false, 'marked' => false])
        ->and($audit->customerDriven)->toHaveCount(1)
        ->and($audit->customerDriven[0]['action'])->toBe('reactivated')
        ->and($audit->customerDriven[0]['feeId'])->toBe('fee-cvu')
        ->and($audit->customerDriven[0]['adminId'])->toBe('admin-2')
        ->and($audit->customerDriven[0]['before']['active'])->toBeFalse()
        ->and($audit->customerDriven[0]['after']['active'])->toBeTrue();
});

it('does nothing when the customer has no fees to change', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(customerFee('fee-default', null, true));
    $audit = new FakeFeeAuditTrail;

    (new DeactivateCustomerFeesHandler($fees, $audit))->handle(new DeactivateCustomerFeesCommand('customer-1', 'admin-1', '203.0.113.10'));
    (new ReactivateCustomerFeesHandler($fees, $audit, new FakeCustomerCvus))->handle(new ReactivateCustomerFeesCommand('customer-1', 'admin-1', '203.0.113.10'));

    expect(feeState($fees, 'fee-default'))->toBe(['active' => true, 'marked' => false])
        ->and($audit->customerDriven)->toBe([]);
});

it('skips account fees with inactive cvu when reactivating customer fees', function (): void {
    $fees = new FakeFeeRepository;
    $fees->save(customerFee('fee-closed-cvu', 'customer-1', true, FeeMethod::Cvu, 'cvu-closed'));
    $fees->save(customerFee('fee-active-cvu', 'customer-1', true, FeeMethod::Qr, 'cvu-active'));
    $fees->save(customerFee('fee-customer', 'customer-1', true, FeeMethod::Card));
    $audit = new FakeFeeAuditTrail;
    (new DeactivateCustomerFeesHandler($fees, $audit))
        ->handle(new DeactivateCustomerFeesCommand('customer-1', 'admin-1', '203.0.113.10'));
    $audit->customerDriven = [];

    (new ReactivateCustomerFeesHandler($fees, $audit, new FakeCustomerCvus(['cvu-active' => 'customer-1'])))
        ->handle(new ReactivateCustomerFeesCommand('customer-1', 'admin-2', '203.0.113.20'));

    expect(feeState($fees, 'fee-closed-cvu')['active'])->toBeFalse()
        ->and(feeState($fees, 'fee-active-cvu')['active'])->toBeTrue()
        ->and(feeState($fees, 'fee-customer')['active'])->toBeTrue()
        ->and(array_column($audit->customerDriven, 'feeId'))->toEqualCanonicalizing(['fee-active-cvu', 'fee-customer']);
});
