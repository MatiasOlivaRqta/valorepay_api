<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

uses(RefreshDatabase::class);

function insertOwnCvusCustomer(string $email): CustomerModel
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

    return CustomerModel::query()->findOrFail($id);
}

/** @param array<string, mixed> $overrides */
function insertOwnCvu(string $customerId, string $cvu, string $createdAt, array $overrides = []): void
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

function getOwnCvus(mixed $test, string $token, string $query = ''): TestResponse
{
    app('auth')->forgetGuards();

    return $test->withCredentials()->withUnencryptedCookie('client_token', $token)
        ->getJson('/api/v1/client/cvus'.$query);
}

beforeEach(function (): void {
    $this->customer = insertOwnCvusCustomer('acme@valorepay.test');
    $this->token = $this->customer->createToken('client', ['client'], now()->addHour())->plainTextToken;
});

it("lists only the authenticated customer's active CVUs with their balance, newest first", function (): void {
    insertOwnCvu($this->customer->id, '0000123400000000000011', '2026-11-01 10:00:00', ['alias' => 'rio.mesa.nube', 'balance' => 150000]);
    insertOwnCvu($this->customer->id, '0000123400000000000022', '2026-11-02 10:00:00', ['provider' => 'B']);
    insertOwnCvu($this->customer->id, '0000123400000000000033', '2026-11-03 10:00:00', ['active' => false]);
    insertOwnCvu($this->customer->id, '0000123400000000000044', '2026-11-04 10:00:00', ['active' => false, 'deactivated_at' => '2026-11-05 10:00:00']);

    $response = getOwnCvus($this, $this->token);

    $response->assertOk()
        ->assertJsonPath('message', 'Own CVUs.')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.cvu', '0000123400000000000022')
        ->assertJsonPath('data.0.alias', null)
        ->assertJsonPath('data.0.provider', 'B')
        ->assertJsonPath('data.0.balance', 0)
        ->assertJsonPath('data.1.cvu', '0000123400000000000011')
        ->assertJsonPath('data.1.alias', 'rio.mesa.nube')
        ->assertJsonPath('data.1.provider', 'A')
        ->assertJsonPath('data.1.balance', 150000)
        ->assertJsonPath('meta.total', 2);
    expect($response->json('data.0.id'))->toBeString()
        ->and($response->json('data.0.created_at'))->toStartWith('2026-11-02');
});

it("does not include another customer's CVUs", function (): void {
    $other = insertOwnCvusCustomer('other@valorepay.test');
    insertOwnCvu($other->id, '0000123400000000000099', '2026-11-01 10:00:00');

    getOwnCvus($this, $this->token)
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0);
});

it('rejects requests without a session', function (): void {
    $this->getJson('/api/v1/client/cvus')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('rejects an admin token', function (): void {
    $admin = AdminModel::create(['name' => 'Demo Admin', 'email' => 'admin@valorepay.test', 'password' => 'correct-password']);
    $adminToken = $admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($adminToken)->getJson('/api/v1/client/cvus')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('rejects a token that only has the two-factor ability', function (): void {
    $twoFactorToken = $this->customer->createToken('client', ['two-factor'], now()->addHour())->plainTextToken;

    getOwnCvus($this, $twoFactorToken)->assertForbidden();
});

it('paginates with 20 per page by default and at most 100', function (): void {
    foreach (range(1, 21) as $number) {
        insertOwnCvu($this->customer->id, str_pad((string) $number, 22, '0', STR_PAD_LEFT), '2026-11-01 10:00:00');
    }

    getOwnCvus($this, $this->token)
        ->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.last_page', 2);

    getOwnCvus($this, $this->token, '?per_page=101')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});
