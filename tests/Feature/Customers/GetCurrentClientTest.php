<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    DB::table('customers')->insert([
        'id' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11',
        'email' => 'jane@valorepay.test',
        'type' => 'C',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'dob' => '1990-05-10',
        'gender' => 'female',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ]);
    $this->customer = CustomerModel::query()->findOrFail('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11');
});

it('returns the current client for a client cookie', function (): void {
    $token = $this->customer->createToken('client', ['client'], now()->addHour())->plainTextToken;

    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $token)->getJson('/api/v1/client/me');

    $response->assertOk()
        ->assertExactJson([
            'message' => 'Current client.',
            'data' => [
                'id' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11',
                'email' => 'jane@valorepay.test',
                'first_name' => 'Jane',
                'last_name' => 'Doe',
            ],
        ]);
});

it('returns 401 UNAUTHENTICATED without a cookie', function (): void {
    $this->getJson('/api/v1/client/me')
        ->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Unauthenticated.',
            'data' => null,
            'code' => 'UNAUTHENTICATED',
        ]);
});

it('does not let a client token access the admin panel', function (): void {
    $token = $this->customer->createToken('client', ['client'], now()->addHour())->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/admin/me')->assertUnauthorized();
});
