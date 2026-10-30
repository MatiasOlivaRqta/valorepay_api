<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
});

it('returns a token that expires in 1 hour for valid credentials', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-10-28 12:00:00 UTC'));

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['message', 'data' => ['token', 'expires_at']])
        ->assertJsonPath('data.expires_at', '2026-10-28T13:00:00+00:00');
    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
});

it('returns 401 INVALID_CREDENTIALS for a wrong password', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'wrong-password',
    ]);

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Invalid credentials.',
            'data' => null,
            'code' => 'INVALID_CREDENTIALS',
        ]);
});

it('returns 422 VALIDATION_ERROR when fields are missing', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', []);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'The given data was invalid.')
        ->assertJsonPath('data', null)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email', 'password']);
});

it('returns 422 VALIDATION_ERROR for an email the domain does not accept', function (string $email): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => $email,
        'password' => 'correct-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email']);
})->with(['a@localhost', 'ñ@valorepay.test']);

it('includes an X-Request-Id header in the response', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'wrong-password',
    ]);

    $response->assertHeader('X-Request-Id');
    expect(Str::isUuid($response->headers->get('X-Request-Id')))->toBeTrue();
});

it('returns the same 401 INVALID_CREDENTIALS for an unknown email', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'unknown@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Invalid credentials.',
            'data' => null,
            'code' => 'INVALID_CREDENTIALS',
        ]);
});
