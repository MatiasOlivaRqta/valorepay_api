<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
});

it('returns the id, name and email for a valid token', function (): void {
    $token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/admin/me');

    $response->assertOk()
        ->assertExactJson([
            'message' => 'Current admin.',
            'data' => [
                'id' => $this->admin->id,
                'name' => 'Demo Admin',
                'email' => 'admin@valorepay.test',
            ],
        ]);
});

it('returns 401 UNAUTHENTICATED without a token', function (): void {
    $response = $this->getJson('/api/v1/admin/me');

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Unauthenticated.',
            'data' => null,
            'code' => 'UNAUTHENTICATED',
        ]);
});

it('returns 401 UNAUTHENTICATED for an expired token', function (): void {
    $token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    $this->travel(61)->minutes();

    $response = $this->withToken($token)->getJson('/api/v1/admin/me');

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Unauthenticated.',
            'data' => null,
            'code' => 'UNAUTHENTICATED',
        ]);
});

it('returns 403 FORBIDDEN for a token without the admin ability', function (): void {
    $token = $this->admin->createToken('other', ['other'], now()->addHour())->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/admin/me');

    $response->assertForbidden()
        ->assertExactJson([
            'message' => 'Forbidden.',
            'data' => null,
            'code' => 'FORBIDDEN',
        ]);
});
