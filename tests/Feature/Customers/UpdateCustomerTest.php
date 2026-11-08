<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\Customers\FakeEmailConfirmationEmailSender;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Application\Contracts\EmailConfirmationEmailSenderInterface;
use ValorePay\Customers\Infrastructure\Mail\EmailConfirmationMail;

uses(RefreshDatabase::class);

const UPDATE_CUSTOMER_ID = '7a1d3c5e-2b4f-4a6c-8e0d-1f2a3b4c5d6e';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    DB::table('customers')->insert([
        'id' => UPDATE_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'email_verified_at' => '2026-11-01 09:00:00',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
    ]);
    config(['customers.email_confirmation_url' => 'https://client.valorepay.test/email/confirm']);
    Mail::fake();
});

function updateUrl(string $customerId = UPDATE_CUSTOMER_ID): string
{
    return "/api/v1/admin/customers/{$customerId}";
}

function businessBody(array $overrides = []): array
{
    return array_merge(['type' => 'B', 'email' => 'acme@valorepay.test', 'nick' => 'Acme Corp'], $overrides);
}

it('updates the customer and returns the updated data', function (): void {
    $response = $this->withToken($this->token)->patchJson(updateUrl(), [
        'type' => 'C',
        'email' => 'jane@valorepay.test',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'dob' => '1990-05-15',
        'gender' => 'female',
        'is_pep' => true,
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Customer updated.')
        ->assertJsonPath('data.id', UPDATE_CUSTOMER_ID)
        ->assertJsonPath('data.type', 'C')
        ->assertJsonPath('data.email', 'jane@valorepay.test')
        ->assertJsonPath('data.first_name', 'Jane')
        ->assertJsonPath('data.last_name', 'Doe')
        ->assertJsonPath('data.dob', '1990-05-15')
        ->assertJsonPath('data.gender', 'female')
        ->assertJsonPath('data.is_pep', true)
        ->assertJsonPath('data.nick', null)
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.transfer', true);
    $this->assertDatabaseHas('customers', ['id' => UPDATE_CUSTOMER_ID, 'type' => 'C', 'email' => 'jane@valorepay.test', 'first_name' => 'Jane']);
});

it('clears the email verification when the email changes', function (): void {
    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody(['email' => 'corp@valorepay.test']));

    $response->assertOk()->assertJsonPath('data.email_verified_at', null);
    expect(DB::table('customers')->where('id', UPDATE_CUSTOMER_ID)->value('email_verified_at'))->toBeNull();
});

it('keeps the email verification when the email does not change', function (): void {
    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody());

    $response->assertOk();
    expect($response->json('data.email_verified_at'))->toStartWith('2026-11-01T09:00:00')
        ->and(DB::table('customers')->where('id', UPDATE_CUSTOMER_ID)->value('email_verified_at'))->toStartWith('2026-11-01 09:00:00');
});

it('records the update with only the changed fields', function (): void {
    $this->withToken($this->token)->patchJson(updateUrl(), businessBody())->assertOk();

    $entry = DB::table('audit_system')->where('action', 'customer_updated')->sole();

    expect($entry->actor_type)->toBe('admin')
        ->and($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('customer')
        ->and($entry->target_id)->toBe(UPDATE_CUSTOMER_ID)
        ->and(json_decode($entry->old_values, true))->toBe(['nick' => 'Acme'])
        ->and(json_decode($entry->new_values, true))->toBe(['nick' => 'Acme Corp']);
});

it('returns 422 for invalid data without changing anything', function (): void {
    $response = $this->withToken($this->token)->patchJson(updateUrl(), ['type' => 'C', 'email' => 'not-an-email']);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email', 'first_name', 'last_name', 'dob', 'gender']);
    $this->assertDatabaseHas('customers', ['id' => UPDATE_CUSTOMER_ID, 'type' => 'B', 'nick' => 'Acme']);
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('returns 422 when the email is used by another customer', function (): void {
    DB::table('customers')->insert([
        'id' => '8b2e4d6f-3c5a-4b7d-9f1e-2a3b4c5d6e7f',
        'email' => 'taken@valorepay.test',
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Other',
    ]);

    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody(['email' => 'taken@valorepay.test']));

    $response->assertUnprocessable()->assertJsonValidationErrors(['email']);
    $this->assertDatabaseHas('customers', ['id' => UPDATE_CUSTOMER_ID, 'email' => 'acme@valorepay.test']);
});

it('returns 409 CUSTOMER_ALREADY_DEACTIVATED for a deleted customer without changing anything', function (): void {
    DB::table('customers')->where('id', UPDATE_CUSTOMER_ID)->update(['deleted_at' => '2026-11-02 09:00:00']);

    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody());

    $response->assertConflict()->assertJsonPath('code', 'CUSTOMER_ALREADY_DEACTIVATED');
    $this->assertDatabaseHas('customers', ['id' => UPDATE_CUSTOMER_ID, 'nick' => 'Acme']);
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    $response = $this->withToken($this->token)->patchJson(updateUrl('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'), businessBody(['email' => 'new@valorepay.test']));

    $response->assertNotFound()->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('rejects requests without a token or with a limited token', function (): void {
    $this->patchJson(updateUrl(), businessBody())->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

    $limitedToken = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
    $this->withToken($limitedToken)->patchJson(updateUrl(), businessBody())->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

    $this->assertDatabaseHas('customers', ['id' => UPDATE_CUSTOMER_ID, 'nick' => 'Acme']);
});

function clientUpdateBody(string $dob): array
{
    return [
        'type' => 'C',
        'email' => 'acme@valorepay.test',
        'first_name' => 'Alex',
        'last_name' => 'Garcia',
        'dob' => $dob,
        'gender' => 'not_specified',
        'is_pep' => false,
    ];
}

it('returns 422 CUSTOMER_UNDERAGE when changing to a type C customer under 18 without changing anything', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));

    $response = $this->withToken($this->token)->patchJson(updateUrl(), clientUpdateBody('2008-11-09'));

    $response->assertUnprocessable()->assertJsonPath('code', 'CUSTOMER_UNDERAGE');
    $this->assertDatabaseHas('customers', ['id' => UPDATE_CUSTOMER_ID, 'type' => 'B', 'nick' => 'Acme']);
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('updates a type C customer that turns 18 today', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));

    $this->withToken($this->token)->patchJson(updateUrl(), clientUpdateBody('2008-11-08'))
        ->assertOk()
        ->assertJsonPath('data.dob', '2008-11-08');
});

it('sends a confirmation link to the new email and stores the token hashed for 10 minutes', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));

    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody(['email' => 'corp@valorepay.test']));

    $response->assertOk()->assertJsonPath('data.confirmation_link_sent', true);
    $customer = DB::table('customers')->where('id', UPDATE_CUSTOMER_ID)->first();
    expect($customer->email_confirmation_token)->toHaveLength(64)
        ->and($customer->email_confirmation_token_expires_at)->toStartWith('2026-11-08 12:10:00');
    Mail::assertSent(EmailConfirmationMail::class, static fn (EmailConfirmationMail $mail): bool => $mail->hasTo('corp@valorepay.test')
        && str_starts_with($mail->link, 'https://client.valorepay.test/email/confirm?token=')
        && hash('sha256', substr($mail->link, strlen('https://client.valorepay.test/email/confirm?token='))) === $customer->email_confirmation_token);
});

it('does not send a confirmation link when the email does not change', function (): void {
    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody());

    $response->assertOk()->assertJsonPath('data.confirmation_link_sent', false);
    Mail::assertNothingSent();
    expect(DB::table('customers')->where('id', UPDATE_CUSTOMER_ID)->value('email_confirmation_token'))->toBeNull();
});

it('returns 503 EMAIL_DELIVERY_FAILED without saving anything when the confirmation email cannot be sent', function (): void {
    $emails = new FakeEmailConfirmationEmailSender;
    $emails->failing = true;
    $this->app->instance(EmailConfirmationEmailSenderInterface::class, $emails);

    $response = $this->withToken($this->token)->patchJson(updateUrl(), businessBody(['email' => 'corp@valorepay.test']));

    $response->assertStatus(503)->assertJsonPath('code', 'EMAIL_DELIVERY_FAILED');
    $this->assertDatabaseHas('customers', [
        'id' => UPDATE_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'nick' => 'Acme',
        'email_confirmation_token' => null,
    ]);
    expect(DB::table('customers')->where('id', UPDATE_CUSTOMER_ID)->value('email_verified_at'))->toStartWith('2026-11-01 09:00:00')
        ->and(DB::table('audit_system')->count())->toBe(0);
});
