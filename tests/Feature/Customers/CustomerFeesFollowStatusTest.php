<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Application\Contracts\CustomerFeesChange;
use ValorePay\Customers\Application\Contracts\CustomerFeesInterface;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

function insertCustomerWithFees(): string
{
    $id = (string) Str::uuid7();
    DB::table('customers')->insert([
        'id' => $id,
        'email' => "{$id}@valorepay.test",
        'first_name' => 'First',
        'last_name' => 'Last',
        'dob' => '1990-01-01',
        'gender' => 'not_specified',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

/** @param array<string, mixed> $overrides */
function insertFeeOf(?string $customerId, array $overrides = []): string
{
    $id = (string) Str::uuid7();
    DB::table('fees')->insert([
        'id' => $id,
        'customer_id' => $customerId,
        'cvu_id' => null,
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => true,
        'requested_by' => (string) Str::uuid7(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);

    return $id;
}

function feeIsActive(string $feeId): bool
{
    return (bool) DB::table('fees')->where('id', $feeId)->value('active');
}

function auditedFeeIds(string $action): array
{
    return DB::table('audit_system')->where('action', $action)->pluck('target_id')->all();
}

it('deactivates the active fees of the customer and audits each one, leaving other fees untouched', function (): void {
    $customerId = insertCustomerWithFees();
    $otherCustomerId = insertCustomerWithFees();
    $cvuFee = insertFeeOf($customerId);
    $qrFee = insertFeeOf($customerId, ['method' => 'qr']);
    $defaultFee = insertFeeOf(null);
    $otherCustomerFee = insertFeeOf($otherCustomerId);

    $this->withToken($this->token)->deleteJson("/api/v1/admin/customers/{$customerId}", ['cvu_fate' => 'receive_only'])->assertOk();

    expect(feeIsActive($cvuFee))->toBeFalse()
        ->and(feeIsActive($qrFee))->toBeFalse()
        ->and(feeIsActive($defaultFee))->toBeTrue()
        ->and(feeIsActive($otherCustomerFee))->toBeTrue()
        ->and(auditedFeeIds('fee_deactivated_with_customer'))->toEqualCanonicalizing([$cvuFee, $qrFee]);

    $entry = DB::table('audit_system')->where('action', 'fee_deactivated_with_customer')->where('target_id', $cvuFee)->sole();
    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('fee')
        ->and(json_decode($entry->old_values, true)['active'])->toBeTrue()
        ->and(json_decode($entry->new_values, true)['active'])->toBeFalse();
});

it('reactivates only the fees deactivated with the customer', function (): void {
    $customerId = insertCustomerWithFees();
    $feeOffWithCustomer = insertFeeOf($customerId);
    $feeOffBefore = insertFeeOf($customerId, ['method' => 'card', 'active' => false]);
    $this->withToken($this->token)->deleteJson("/api/v1/admin/customers/{$customerId}", ['cvu_fate' => 'receive_only'])->assertOk();

    app('auth')->forgetGuards();
    $this->withToken($this->token)->patchJson("/api/v1/admin/customers/{$customerId}/reactivate")->assertOk();

    expect(feeIsActive($feeOffWithCustomer))->toBeTrue()
        ->and(feeIsActive($feeOffBefore))->toBeFalse()
        ->and(auditedFeeIds('fee_reactivated_with_customer'))->toBe([$feeOffWithCustomer])
        ->and(DB::table('fees')->where('id', $feeOffWithCustomer)->value('deactivated_with_customer'))->toBeFalse();
});

it('applies nothing when changing the fees fails', function (string $failingStep): void {
    $customerId = insertCustomerWithFees();
    $feeId = insertFeeOf($customerId);
    if ($failingStep === 'reactivate') {
        $this->withToken($this->token)->deleteJson("/api/v1/admin/customers/{$customerId}", ['cvu_fate' => 'receive_only'])->assertOk();
        app('auth')->forgetGuards();
    }
    $customerBefore = (array) DB::table('customers')->where('id', $customerId)->first(['active', 'deleted_at']);
    $feeBefore = feeIsActive($feeId);
    $this->app->bind(CustomerFeesInterface::class, fn () => new class implements CustomerFeesInterface
    {
        public function deactivateFor(CustomerFeesChange $change): void
        {
            throw new RuntimeException('Fees are unavailable.');
        }

        public function reactivateFor(CustomerFeesChange $change): void
        {
            throw new RuntimeException('Fees are unavailable.');
        }
    });

    $response = $failingStep === 'deactivate'
        ? $this->withToken($this->token)->deleteJson("/api/v1/admin/customers/{$customerId}", ['cvu_fate' => 'receive_only'])
        : $this->withToken($this->token)->patchJson("/api/v1/admin/customers/{$customerId}/reactivate");

    $response->assertStatus(500);
    expect((array) DB::table('customers')->where('id', $customerId)->first(['active', 'deleted_at']))->toBe($customerBefore)
        ->and(feeIsActive($feeId))->toBe($feeBefore);
})->with(['deactivate', 'reactivate']);

it('keeps every fee when the column migration is rolled back and applied again', function (): void {
    insertFeeOf(null);
    insertFeeOf(null, ['active' => false]);
    $migration = require database_path('migrations/2026_11_16_000000_add_deactivated_with_customer_to_fees_table.php');

    $migration->down();
    $migration->up();

    expect(DB::table('fees')->count())->toBe(2)
        ->and(DB::table('fees')->where('deactivated_with_customer', false)->count())->toBe(2);
});
