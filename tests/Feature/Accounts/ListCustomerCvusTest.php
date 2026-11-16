<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

function insertCvuCustomer(string $email): string
{
    $id = (string) Str::uuid7();
    DB::table('customers')->insert([
        'id' => $id,
        'email' => $email,
        'type' => 'B',
        'nick' => 'Acme',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ]);

    return $id;
}

/** @param array<string, mixed> $overrides */
function insertCvu(string $customerId, string $cvu, string $createdAt, array $overrides = []): void
{
    DB::table('cvus')->insert([
        'id' => (string) Str::uuid7(),
        'customer_id' => $customerId,
        'provider' => 'A',
        'cvu' => $cvu,
        'alias' => null,
        'balance' => 0,
        'active' => true,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        ...$overrides,
    ]);
}

it("lists only the customer's CVUs newest first with all fields and pagination meta", function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');
    $otherCustomerId = insertCvuCustomer('other@valorepay.test');
    insertCvu($customerId, '0000123400000000000011', '2026-11-01 10:00:00', ['alias' => 'rio.mesa.nube']);
    insertCvu($customerId, '0000123400000000000022', '2026-11-02 10:00:00', ['provider' => 'B', 'balance' => 150, 'active' => false]);
    insertCvu($otherCustomerId, '0000123400000000000033', '2026-11-03 10:00:00');

    $response = $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?per_page=1");

    $response->assertOk()
        ->assertJsonPath('message', 'Customer CVUs.')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cvu', '0000123400000000000022')
        ->assertJsonPath('data.0.alias', null)
        ->assertJsonPath('data.0.provider', 'B')
        ->assertJsonPath('data.0.balance', 150)
        ->assertJsonPath('data.0.active', false)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 1)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2);
    expect($response->json('data.0.id'))->toBeString()
        ->and($response->json('data.0.created_at'))->toStartWith('2026-11-02');

    $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?per_page=1&page=2")
        ->assertOk()
        ->assertJsonPath('data.0.cvu', '0000123400000000000011')
        ->assertJsonPath('data.0.alias', 'rio.mesa.nube')
        ->assertJsonPath('data.0.provider', 'A')
        ->assertJsonPath('data.0.balance', 0)
        ->assertJsonPath('data.0.active', true);
});

it('returns an empty list for a customer without CVUs', function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');

    $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus")
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0);
});

it('includes the pending CVU status in meta', function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');
    DB::table('pending_cvus')->insert([
        'customer_id' => $customerId,
        'status' => 'failed',
        'attempts' => 6,
        'last_attempt_at' => '2026-11-16 10:00:00',
    ]);

    $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus")
        ->assertOk()
        ->assertJsonPath('meta.pending_cvu', [
            'status' => 'failed',
            'attempts' => 6,
            'last_attempt_at' => '2026-11-16T10:00:00+00:00',
        ]);
});

it('returns null pending_cvu when there is none', function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');

    $response = $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus")->assertOk();

    expect($response->json('meta'))->toHaveKey('pending_cvu')
        ->and($response->json('meta.pending_cvu'))->toBeNull();
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/customers/0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11/cvus')
        ->assertNotFound()
        ->assertJsonPath('code', 'CUSTOMER_NOT_FOUND')
        ->assertJsonPath('data', null);
});

it('rejects unauthenticated and client-token requests', function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');
    $clientToken = $this->admin->createToken('client', ['client'], now()->addHour())->plainTextToken;

    $this->getJson("/api/v1/admin/customers/{$customerId}/cvus")
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->withToken($clientToken)->getJson("/api/v1/admin/customers/{$customerId}/cvus")
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

it('filters the customer\'s CVUs by part of the CVU or alias, case-insensitive', function (string $search, array $expectedCvus): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');
    $otherCustomerId = insertCvuCustomer('other@valorepay.test');
    insertCvu($customerId, '0000123400000000000011', '2026-11-01 10:00:00', ['alias' => 'rio.mesa.nube']);
    insertCvu($customerId, '0000123400000000000022', '2026-11-02 10:00:00', ['alias' => 'sol.mesa.luz']);
    insertCvu($customerId, '0000123400000000000033', '2026-11-03 10:00:00', ['alias' => 'casa.verde.mar']);
    insertCvu($otherCustomerId, '0000123400000000000044', '2026-11-04 10:00:00', ['alias' => 'otra.mesa.azul']);

    $response = $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?search={$search}");

    $response->assertOk()->assertJsonPath('meta.total', count($expectedCvus));
    expect(array_column($response->json('data'), 'cvu'))->toBe($expectedCvus);
})->with([
    'part of the alias' => ['mesa', ['0000123400000000000022', '0000123400000000000011']],
    'alias in uppercase' => ['MESA', ['0000123400000000000022', '0000123400000000000011']],
    'part of the CVU' => ['00000033', ['0000123400000000000033']],
    'no match' => ['zzz', []],
]);

it('treats % and _ in the search as literal characters', function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');
    insertCvu($customerId, '0000123400000000000011', '2026-11-01 10:00:00', ['alias' => 'rio.mesa.nube']);

    foreach (['%', '_', '\\'] as $search) {
        $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?search=".urlencode($search))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }
});

it('filters by active and combines it with the search', function (): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');
    insertCvu($customerId, '0000123400000000000011', '2026-11-01 10:00:00', ['alias' => 'rio.mesa.nube']);
    insertCvu($customerId, '0000123400000000000022', '2026-11-02 10:00:00', ['alias' => 'sol.mesa.luz', 'active' => false]);
    insertCvu($customerId, '0000123400000000000033', '2026-11-03 10:00:00', ['alias' => 'casa.verde.mar', 'active' => false]);

    $inactive = $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?active=false")->assertOk();
    $activeMesa = $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?active=true&search=mesa")->assertOk();
    $inactiveMesa = $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?active=false&search=mesa")->assertOk();

    expect(array_column($inactive->json('data'), 'cvu'))->toBe(['0000123400000000000033', '0000123400000000000022'])
        ->and(array_column($activeMesa->json('data'), 'cvu'))->toBe(['0000123400000000000011'])
        ->and(array_column($inactiveMesa->json('data'), 'cvu'))->toBe(['0000123400000000000022']);
});

it('returns 422 VALIDATION_ERROR for an invalid active value or a search over 100 characters', function (string $query): void {
    $customerId = insertCvuCustomer('acme@valorepay.test');

    $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$customerId}/cvus?{$query}")
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
})->with([
    'invalid active' => ['active=maybe'],
    'search too long' => ['search='.str_repeat('a', 101)],
]);
