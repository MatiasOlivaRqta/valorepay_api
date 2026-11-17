<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

function insertApplicableFeesCustomer(): string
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
        'transfer' => false,
        'is_pep' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

function insertCustomerFeesCvu(string $customerId, string $number): string
{
    $id = (string) Str::uuid7();
    DB::table('cvus')->insert([
        'id' => $id,
        'customer_id' => $customerId,
        'provider' => 'A',
        'cvu' => $number,
        'alias' => null,
        'balance' => 0,
        'active' => true,
        'deactivated_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

/** @param array<string, mixed> $overrides */
function insertApplicableFee(array $overrides = []): string
{
    $id = (string) Str::uuid7();
    DB::table('fees')->insert([
        'id' => $id,
        'customer_id' => null,
        'cvu_id' => null,
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => true,
        'requested_by' => (string) Str::uuid7(),
        'created_at' => Carbon::parse('2026-01-01 00:00:00'),
        'updated_at' => Carbon::parse('2026-01-01 00:00:00'),
        ...$overrides,
    ]);

    return $id;
}

/** @param array<string, mixed> $query */
function listCustomerFees(object $test, string $customerId, array $query = []): TestResponse
{
    return $test->withToken($test->token)->getJson("/api/v1/admin/customers/{$customerId}/fees?".http_build_query($query));
}

/** @return array<string, string> */
function levelsById(TestResponse $response): array
{
    return collect($response->json('data'))->mapWithKeys(fn (array $fee): array => [$fee['id'] => $fee['level']])->all();
}

it("lists default, customer and account fees with their level, excluding other customers' fees", function (): void {
    $customerId = insertApplicableFeesCustomer();
    $otherCustomerId = insertApplicableFeesCustomer();
    $cvuId = insertCustomerFeesCvu($customerId, '0000123400000000000001');
    $otherCvuId = insertCustomerFeesCvu($otherCustomerId, '0000123400000000000002');
    $defaultFee = insertApplicableFee();
    $customerFee = insertApplicableFee(['customer_id' => $customerId, 'method' => 'card']);
    $accountFee = insertApplicableFee(['customer_id' => $customerId, 'cvu_id' => $cvuId]);
    insertApplicableFee(['customer_id' => $otherCustomerId, 'method' => 'qr']);
    insertApplicableFee(['customer_id' => $otherCustomerId, 'cvu_id' => $otherCvuId]);

    $response = listCustomerFees($this, $customerId);

    $response->assertOk()
        ->assertJsonPath('message', 'Fees.')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.current_page', 1);
    expect(levelsById($response))->toEqualCanonicalizing([
        $defaultFee => 'default',
        $customerFee => 'customer',
        $accountFee => 'account',
    ]);
    $account = collect($response->json('data'))->firstWhere('id', $accountFee);
    expect($account['cvu_id'])->toBe($cvuId)
        ->and($account['cvu'])->toBe('0000123400000000000001');
});

it('filters by active, type and method across levels', function (): void {
    $customerId = insertApplicableFeesCustomer();
    $cvuId = insertCustomerFeesCvu($customerId, '0000123400000000000003');
    $defaultMatch = insertApplicableFee(['type' => 'WDW', 'method' => 'card']);
    $customerMatch = insertApplicableFee(['customer_id' => $customerId, 'type' => 'WDW', 'method' => 'card']);
    insertApplicableFee(['customer_id' => $customerId, 'type' => 'WDW', 'method' => 'card', 'active' => false]);
    insertApplicableFee(['customer_id' => $customerId, 'cvu_id' => $cvuId, 'type' => 'DEP', 'method' => 'card']);
    insertApplicableFee(['type' => 'WDW', 'method' => 'qr']);

    $response = listCustomerFees($this, $customerId, ['active' => 'true', 'type' => 'WDW', 'method' => 'card']);

    $response->assertOk()->assertJsonPath('meta.total', 2);
    expect(array_keys(levelsById($response)))->toEqualCanonicalizing([$defaultMatch, $customerMatch]);

    listCustomerFees($this, $customerId, ['type' => 'WDW', 'method' => 'qr', 'active' => 'false'])
        ->assertOk()
        ->assertJsonPath('meta.total', 0)
        ->assertJsonCount(0, 'data');
});

it("filters by cvu returning only that account's fees", function (): void {
    $customerId = insertApplicableFeesCustomer();
    $cvuId = insertCustomerFeesCvu($customerId, '0000123400000000000004');
    $otherCvuId = insertCustomerFeesCvu($customerId, '0000123400000000000005');
    insertApplicableFee();
    insertApplicableFee(['customer_id' => $customerId, 'method' => 'card']);
    $accountFee = insertApplicableFee(['customer_id' => $customerId, 'cvu_id' => $cvuId]);
    insertApplicableFee(['customer_id' => $customerId, 'cvu_id' => $otherCvuId]);

    $response = listCustomerFees($this, $customerId, ['cvu_id' => $cvuId]);

    $response->assertOk()->assertJsonPath('meta.total', 1);
    expect(levelsById($response))->toBe([$accountFee => 'account']);
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    listCustomerFees($this, (string) Str::uuid7())
        ->assertNotFound()
        ->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');
});

it('rejects the request without an admin token', function (): void {
    $customerId = insertApplicableFeesCustomer();

    $this->getJson("/api/v1/admin/customers/{$customerId}/fees")->assertUnauthorized();
});

it('rejects invalid filters with 422', function (): void {
    $customerId = insertApplicableFeesCustomer();

    listCustomerFees($this, $customerId, ['cvu_id' => 'not-a-uuid', 'type' => 'XXX', 'method' => 'cash', 'active' => 'maybe', 'per_page' => 101])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['cvu_id', 'type', 'method', 'active', 'per_page']);
});
