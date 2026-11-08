<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

const CONFIRM_CUSTOMER_ID = '3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f';
const CONFIRM_PLAIN_TOKEN = 'plain-confirmation-token';

beforeEach(function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));
    DB::table('customers')->insert([
        'id' => CONFIRM_CUSTOMER_ID,
        'email' => 'corp@valorepay.test',
        'email_verified_at' => null,
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
        'email_confirmation_token' => hash('sha256', CONFIRM_PLAIN_TOKEN),
        'email_confirmation_token_expires_at' => '2026-11-08 12:10:00',
    ]);
});

function confirmedCustomer(): object
{
    return DB::table('customers')->where('id', CONFIRM_CUSTOMER_ID)->first();
}

function confirmEmail(string $token = CONFIRM_PLAIN_TOKEN): TestResponse
{
    return test()->postJson('/api/v1/client/email/confirm', ['token' => $token]);
}

it('confirms the email with a valid token and clears the token', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:05:00'));

    confirmEmail()->assertOk()->assertJsonPath('message', 'Email confirmed.')->assertJsonPath('data', null);

    $customer = confirmedCustomer();
    expect($customer->email_verified_at)->toStartWith('2026-11-08 12:05:00')
        ->and($customer->email_confirmation_token)->toBeNull()
        ->and($customer->email_confirmation_token_expires_at)->toBeNull();
});

it('records the confirmation with the customer as actor', function (): void {
    confirmEmail()->assertOk();

    $entry = DB::table('audit_system')->where('action', 'customer_email_confirmed')->sole();

    expect($entry->actor_type)->toBe('customer')
        ->and($entry->actor_id)->toBe(CONFIRM_CUSTOMER_ID)
        ->and($entry->target_type)->toBe('customer')
        ->and($entry->target_id)->toBe(CONFIRM_CUSTOMER_ID)
        ->and(json_decode($entry->old_values, true))->toBe(['email_verified' => false])
        ->and(json_decode($entry->new_values, true))->toBe(['email_verified' => true]);
});

it('rejects a token that was already used', function (): void {
    confirmEmail()->assertOk();

    confirmEmail()->assertUnprocessable()->assertJsonPath('code', 'INVALID_EMAIL_CONFIRMATION_TOKEN');
    expect(DB::table('audit_system')->where('action', 'customer_email_confirmed')->count())->toBe(1);
});

it('rejects an expired or unknown token without changes', function (string $token, string $now): void {
    $this->travelTo(new DateTimeImmutable($now));

    confirmEmail($token)->assertUnprocessable()->assertJsonPath('code', 'INVALID_EMAIL_CONFIRMATION_TOKEN');

    $customer = confirmedCustomer();
    expect($customer->email_verified_at)->toBeNull()
        ->and($customer->email_confirmation_token)->toBe(hash('sha256', CONFIRM_PLAIN_TOKEN))
        ->and(DB::table('audit_system')->count())->toBe(0);
})->with([
    'expired token' => [CONFIRM_PLAIN_TOKEN, '2026-11-08 12:10:00'],
    'unknown token' => ['unknown-token', '2026-11-08 12:05:00'],
]);

it('rejects the token of a deleted customer without verifying the email', function (): void {
    DB::table('customers')->where('id', CONFIRM_CUSTOMER_ID)->update(['deleted_at' => '2026-11-08 11:00:00']);

    confirmEmail()->assertUnprocessable()->assertJsonPath('code', 'INVALID_EMAIL_CONFIRMATION_TOKEN');
    expect(confirmedCustomer()->email_verified_at)->toBeNull();
});

it('requires the token', function (): void {
    $this->postJson('/api/v1/client/email/confirm', [])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['token']);
});

it('limits the attempts to 5 per minute', function (): void {
    foreach (range(1, 5) as $attempt) {
        confirmEmail('unknown-token')->assertUnprocessable();
    }

    confirmEmail('unknown-token')->assertTooManyRequests();
});
