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
    $admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

function insertCustomers(int $count): void
{
    for ($number = 1; $number <= $count; $number++) {
        DB::table('customers')->insert([
            'id' => (string) Str::uuid7(),
            'email' => "customer{$number}@valorepay.test",
            'first_name' => "First{$number}",
            'last_name' => "Last{$number}",
            'dob' => '1990-01-01',
            'gender' => 'not_specified',
            'active' => true,
            'transfer' => false,
            'is_pep' => false,
            'created_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($number),
            'updated_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($number),
        ]);
    }
}

function givenPendingCvu(string $email, string $status): void
{
    DB::table('pending_cvus')->insert([
        'customer_id' => DB::table('customers')->where('email', $email)->value('id'),
        'status' => $status,
        'attempts' => 6,
        'last_attempt_at' => '2026-11-16 10:00:00',
    ]);
}

function cvuCreationFailedByEmail(TestResponse $response): array
{
    return collect($response->json('data'))->mapWithKeys(fn (array $customer): array => [$customer['email'] => $customer['cvu_creation_failed']])->all();
}

it('flags customers whose CVU creation failed', function (): void {
    insertCustomers(2);
    givenPendingCvu('customer1@valorepay.test', 'failed');

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers')->assertOk();

    expect(cvuCreationFailedByEmail($response))->toBe([
        'customer2@valorepay.test' => false,
        'customer1@valorepay.test' => true,
    ]);
});

it('does not flag pending or healthy customers', function (): void {
    insertCustomers(2);
    givenPendingCvu('customer1@valorepay.test', 'pending');

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers')->assertOk();

    expect(cvuCreationFailedByEmail($response))->toBe([
        'customer2@valorepay.test' => false,
        'customer1@valorepay.test' => false,
    ]);
});

it('returns the 20 newest customers with the pagination meta', function (): void {
    insertCustomers(25);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonPath('message', 'Customers.')
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('data.0', [
            'id' => DB::table('customers')->where('email', 'customer25@valorepay.test')->value('id'),
            'type' => 'C',
            'nick' => null,
            'first_name' => 'First25',
            'last_name' => 'Last25',
            'dob' => '1990-01-01',
            'gender' => 'not_specified',
            'is_pep' => false,
            'email_verified_at' => null,
            'email' => 'customer25@valorepay.test',
            'active' => true,
            'transfer' => false,
            'deleted_at' => null,
            'cvu_creation_failed' => false,
        ])
        ->assertJsonPath('data.19.email', 'customer6@valorepay.test')
        ->assertJsonPath('meta', [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 25,
            'last_page' => 2,
        ]);
});

it('returns the remaining customers on the second page', function (): void {
    insertCustomers(25);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?page=2');

    $response->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.email', 'customer5@valorepay.test')
        ->assertJsonPath('data.4.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.total', 25);
});

it('honors per_page', function (): void {
    insertCustomers(25);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?per_page=10');

    $response->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.last_page', 3);
});

it('returns 422 VALIDATION_ERROR for an invalid page or per_page', function (string $query, string $field): void {
    $response = $this->withToken($this->token)->getJson("/api/v1/admin/customers?{$query}");

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors([$field]);
})->with([
    ['page=0', 'page'],
    ['page=abc', 'page'],
    ['per_page=0', 'per_page'],
    ['per_page=101', 'per_page'],
]);

it('excludes deactivated customers from data and total', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['deleted_at' => now()]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.email', 'customer3@valorepay.test')
        ->assertJsonPath('data.1.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 2);
});

it('returns an empty list with total 0 when there are no customers', function (): void {
    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta', [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 0,
            'last_page' => 1,
        ]);
});

it('returns 401 without a token', function (): void {
    $this->getJson('/api/v1/admin/customers')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('returns 403 with a two-factor token', function (): void {
    $admin = AdminModel::query()->firstOrFail();
    $twoFactorToken = $admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;

    $this->withToken($twoFactorToken)->getJson('/api/v1/admin/customers')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

it('breaks created_at ties by id so every customer appears on exactly one page', function (): void {
    $ids = [
        '0199f1d2-0000-7000-8000-000000000003',
        '0199f1d2-0000-7000-8000-000000000001',
        '0199f1d2-0000-7000-8000-000000000004',
        '0199f1d2-0000-7000-8000-000000000002',
    ];
    foreach ($ids as $index => $id) {
        DB::table('customers')->insert([
            'id' => $id,
            'email' => "tie{$index}@valorepay.test",
            'first_name' => 'Tie',
            'last_name' => "Customer{$index}",
            'dob' => '1990-01-01',
            'gender' => 'not_specified',
            'active' => true,
            'transfer' => false,
            'is_pep' => false,
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ]);
    }

    $firstPage = $this->withToken($this->token)->getJson('/api/v1/admin/customers?per_page=2')->json('data.*.id');
    $secondPage = $this->withToken($this->token)->getJson('/api/v1/admin/customers?per_page=2&page=2')->json('data.*.id');

    expect([...$firstPage, ...$secondPage])->toBe([
        '0199f1d2-0000-7000-8000-000000000004',
        '0199f1d2-0000-7000-8000-000000000003',
        '0199f1d2-0000-7000-8000-000000000002',
        '0199f1d2-0000-7000-8000-000000000001',
    ]);
});

it('finds customers by part of the first name across all pages', function (): void {
    insertCustomers(25);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['first_name' => 'Margarita']);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=garit');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 1);
});

it('finds customers by part of the last name across all pages', function (): void {
    insertCustomers(25);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['last_name' => 'Fernandez']);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=nande');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 1);
});

it('finds customers by part of the full name across all pages', function (): void {
    insertCustomers(25);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update([
        'first_name' => 'Margarita',
        'last_name' => 'Fernandez',
    ]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.urlencode('rita Fern'));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 1);
});

it('finds customers by part of the email across all pages', function (): void {
    insertCustomers(25);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['email' => 'unique.mailbox@example.org']);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=mailbox@exam');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'unique.mailbox@example.org')
        ->assertJsonPath('meta.total', 1);
});

it('ignores case when searching', function (): void {
    insertCustomers(25);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update([
        'first_name' => 'Margarita',
        'email' => 'Unique.Mailbox@example.org',
    ]);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=MARGARITA')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.first_name', 'Margarita');

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=unique.mailbox')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.first_name', 'Margarita');
});

it('paginates only the search results', function (): void {
    insertCustomers(30);
    DB::table('customers')
        ->whereIn('email', array_map(static fn (int $number): string => "customer{$number}@valorepay.test", range(1, 25)))
        ->update(['last_name' => 'Fernandez']);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=fernandez&page=2');

    $response->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.email', 'customer5@valorepay.test')
        ->assertJsonPath('meta', [
            'current_page' => 2,
            'per_page' => 20,
            'total' => 25,
            'last_page' => 2,
        ]);
});

it('includes inactive customers and excludes deleted ones from the search', function (): void {
    insertCustomers(3);
    DB::table('customers')->update(['last_name' => 'Fernandez']);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['active' => false]);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['deleted_at' => now()]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=fernandez');

    $response->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.email', 'customer3@valorepay.test')
        ->assertJsonPath('data.1.email', 'customer1@valorepay.test')
        ->assertJsonPath('data.1.active', false);
});

it('finds no deleted customer when the email matches', function (): void {
    insertCustomers(1);
    DB::table('customers')->update(['deleted_at' => now()]);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=customer1@')
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
});

it('treats percent, underscore and backslash as literal text when searching', function (string $search, string $expectedEmail): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['first_name' => '100%off']);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['first_name' => 'snake_case']);
    DB::table('customers')->where('email', 'customer3@valorepay.test')->update(['first_name' => 'back\slash']);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.urlencode($search))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.email', $expectedEmail);
})->with([
    'percent' => ['%', 'customer1@valorepay.test'],
    'underscore' => ['_', 'customer2@valorepay.test'],
    'backslash' => [chr(92), 'customer3@valorepay.test'],
]);

it('returns the full list when the search is blank', function (string $search): void {
    insertCustomers(3);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.urlencode($search))
        ->assertOk()
        ->assertJsonPath('meta.total', 3);
})->with([
    'empty' => [''],
    'spaces' => ['   '],
]);

it('ignores spaces around the search text', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['first_name' => 'Margarita']);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.urlencode('  margarita  '))
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('accepts a search of 100 characters', function (): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.str_repeat('a', 100))
        ->assertOk();
});

it('returns 422 VALIDATION_ERROR for a search longer than 100 characters', function (): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.str_repeat('a', 101))
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('search');
});

it('returns 422 VALIDATION_ERROR for a search with invalid UTF-8', function (string $search): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.$search)
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('search');
})->with([
    'invalid byte' => ['%FF'],
    'truncated sequence' => ['%C3'],
]);

it('accepts a search with accents', function (): void {
    insertCustomers(1);
    DB::table('customers')->update(['first_name' => 'María']);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers?search='.urlencode('María'))
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('returns only the deleted customers with deleted=only', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['deleted_at' => '2026-02-01 10:00:00']);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?deleted=only');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer2@valorepay.test')
        ->assertJsonPath('data.0.deleted_at', '2026-02-01T10:00:00+00:00')
        ->assertJsonPath('meta.total', 1);
});

it('returns deleted and non-deleted customers with deleted=with', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['deleted_at' => '2026-02-01 10:00:00']);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?deleted=with');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.1.email', 'customer2@valorepay.test')
        ->assertJsonPath('data.1.deleted_at', '2026-02-01T10:00:00+00:00')
        ->assertJsonPath('data.0.deleted_at', null)
        ->assertJsonPath('meta.total', 3);
});

it('returns only the customers with transfers enabled with transfer=true', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['transfer' => true]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?transfer=true');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer2@valorepay.test')
        ->assertJsonPath('data.0.transfer', true)
        ->assertJsonPath('meta.total', 1);
});

it('returns only the customers with transfers disabled with transfer=false', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', '!=', 'customer2@valorepay.test')->update(['transfer' => true]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?transfer=false');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer2@valorepay.test')
        ->assertJsonPath('data.0.transfer', false)
        ->assertJsonPath('meta.total', 1);
});

it('combines the filters with each other and with the search', function (): void {
    insertCustomers(4);
    DB::table('customers')->update(['last_name' => 'Fernandez', 'transfer' => true, 'deleted_at' => '2026-02-01 10:00:00']);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['last_name' => 'Lopez']);
    DB::table('customers')->where('email', 'customer3@valorepay.test')->update(['transfer' => false]);
    DB::table('customers')->where('email', 'customer4@valorepay.test')->update(['deleted_at' => null]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=fernandez&deleted=only&transfer=true');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 1);
});

it('returns 422 VALIDATION_ERROR for an invalid filter value', function (string $query, string $field): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/customers?'.$query)
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors($field);
})->with([
    'unknown deleted' => ['deleted=everything', 'deleted'],
    'empty deleted' => ['deleted=', 'deleted'],
    'unknown transfer' => ['transfer=maybe', 'transfer'],
    'numeric transfer' => ['transfer=1', 'transfer'],
    'empty transfer' => ['transfer=', 'transfer'],
]);

it('returns the type and nick of type B customers', function (): void {
    DB::table('customers')->insert([
        'id' => (string) Str::uuid7(),
        'email' => 'acme@valorepay.test',
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
    ]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonPath('data.0.type', 'B')
        ->assertJsonPath('data.0.nick', 'Acme')
        ->assertJsonPath('data.0.first_name', null)
        ->assertJsonPath('data.0.last_name', null);
});

it('finds type B customers by part of the nick', function (): void {
    insertCustomers(3);
    DB::table('customers')->insert([
        'id' => (string) Str::uuid7(),
        'email' => 'contact@valorepay.test',
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme Industries',
    ]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?search=industr');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nick', 'Acme Industries');
});

it('returns only the active customers with active=true', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['active' => false]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?active=true');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.email', 'customer3@valorepay.test')
        ->assertJsonPath('data.1.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 2);
});

it('returns only the inactive customers with active=false and the correct total', function (): void {
    insertCustomers(25);
    DB::table('customers')->whereIn('email', ['customer2@valorepay.test', 'customer4@valorepay.test'])->update(['active' => false]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?active=false');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.email', 'customer4@valorepay.test')
        ->assertJsonPath('data.0.active', false)
        ->assertJsonPath('data.1.email', 'customer2@valorepay.test')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 1);
});

it('combines active with search, transfer and deleted', function (): void {
    insertCustomers(4);
    DB::table('customers')->update(['last_name' => 'Fernandez', 'active' => false, 'transfer' => true, 'deleted_at' => '2026-02-01 10:00:00']);
    DB::table('customers')->where('email', 'customer1@valorepay.test')->update(['active' => true]);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['transfer' => false]);
    DB::table('customers')->where('email', 'customer3@valorepay.test')->update(['last_name' => 'Lopez']);

    $response = $this->withToken($this->token)
        ->getJson('/api/v1/admin/customers?active=false&search=Fernandez&transfer=true&deleted=only');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'customer4@valorepay.test')
        ->assertJsonPath('meta.total', 1);
});

it('rejects an invalid active value', function (): void {
    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?active=maybe');

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['active']);
});
