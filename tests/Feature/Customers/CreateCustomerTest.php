<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Fakes\Customers\FakeIdentityVerificationGateway;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Infrastructure\Mail\VerificationLinkMail;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    $this->gateway = new FakeIdentityVerificationGateway;
    $this->app->instance(IdentityVerificationGatewayInterface::class, $this->gateway);
    Mail::fake();
});

it('creates a type C customer, sends the link and records the audit entry', function (): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/customers', [
        'type' => 'C',
        'email' => 'alex.garcia@valorepay.test',
        'first_name' => 'Alex',
        'last_name' => 'Garcia',
        'dob' => '1990-05-15',
        'gender' => 'not_specified',
        'is_pep' => true,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.type', 'C')
        ->assertJsonPath('data.email', 'alex.garcia@valorepay.test')
        ->assertJsonPath('data.first_name', 'Alex')
        ->assertJsonPath('data.active', false)
        ->assertJsonPath('data.transfer', false)
        ->assertJsonPath('data.verification_link_sent', true);

    $this->assertDatabaseHas('customers', [
        'email' => 'alex.garcia@valorepay.test',
        'type' => 'C',
        'active' => false,
        'transfer' => false,
        'is_pep' => true,
        'password' => null,
    ]);
    $this->assertDatabaseHas('audit_system', [
        'actor_id' => $this->admin->id,
        'action' => 'customer_created',
    ]);
    Mail::assertSent(VerificationLinkMail::class, static fn (VerificationLinkMail $mail): bool => $mail->hasTo('alex.garcia@valorepay.test')
        && $mail->link === FakeIdentityVerificationGateway::LINK);
});

it('creates a type B customer with only nick and email', function (): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/customers', [
        'type' => 'B',
        'email' => 'acme@valorepay.test',
        'nick' => 'Acme',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.type', 'B')
        ->assertJsonPath('data.nick', 'Acme')
        ->assertJsonPath('data.first_name', null)
        ->assertJsonPath('data.verification_link_sent', true);

    $this->assertDatabaseHas('customers', [
        'email' => 'acme@valorepay.test',
        'type' => 'B',
        'nick' => 'Acme',
        'first_name' => null,
        'is_pep' => false,
    ]);
    expect($this->gateway->requests[0]['type'])->toBe(CustomerType::Business);
});

it('rejects an email already used by a customer', function (bool $deleted): void {
    DB::table('customers')->insert([
        'id' => (string) Str::uuid7(),
        'email' => 'taken@valorepay.test',
        'active' => true,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Taken',
        'deleted_at' => $deleted ? now() : null,
    ]);

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/customers', [
        'type' => 'B',
        'email' => 'taken@valorepay.test',
        'nick' => 'Acme',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email']);
    expect(DB::table('customers')->count())->toBe(1);
    Mail::assertNothingSent();
})->with([
    'active customer' => false,
    'deleted customer' => true,
]);

it('rejects missing required data for each type', function (array $payload, string $field): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/customers', $payload);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors([$field]);
    expect(DB::table('customers')->count())->toBe(0);
    Mail::assertNothingSent();
})->with(function (): array {
    $client = [
        'type' => 'C',
        'email' => 'alex.garcia@valorepay.test',
        'first_name' => 'Alex',
        'last_name' => 'Garcia',
        'dob' => '1990-05-15',
        'gender' => 'not_specified',
        'is_pep' => false,
    ];
    $business = ['type' => 'B', 'email' => 'acme@valorepay.test', 'nick' => 'Acme'];
    $without = static fn (array $payload, string $field): array => array_diff_key($payload, [$field => true]);

    return [
        'type C without first name' => [$without($client, 'first_name'), 'first_name'],
        'type C without last name' => [$without($client, 'last_name'), 'last_name'],
        'type C without date of birth' => [$without($client, 'dob'), 'dob'],
        'type C without gender' => [$without($client, 'gender'), 'gender'],
        'type C without is_pep' => [$without($client, 'is_pep'), 'is_pep'],
        'type C with a future date of birth' => [[...$client, 'dob' => '2999-01-01'], 'dob'],
        'type B without nick' => [$without($business, 'nick'), 'nick'],
        'type B with an empty nick' => [[...$business, 'nick' => ''], 'nick'],
        'without type' => [$without($business, 'type'), 'type'],
        'with an unknown type' => [[...$business, 'type' => 'X'], 'type'],
        'without email' => [$without($business, 'email'), 'email'],
        'with a malformed email' => [[...$business, 'email' => 'not-an-email'], 'email'],
    ];
});

it('returns 201 with the link pending when Didit fails', function (): void {
    $this->gateway->unavailable = true;

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/customers', [
        'type' => 'B',
        'email' => 'acme@valorepay.test',
        'nick' => 'Acme',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.email', 'acme@valorepay.test')
        ->assertJsonPath('data.verification_link_sent', false);
    $this->assertDatabaseHas('customers', ['email' => 'acme@valorepay.test']);
    Mail::assertNothingSent();
});

it('rejects unauthenticated requests', function (): void {
    $response = $this->postJson('/api/v1/admin/customers', [
        'type' => 'B',
        'email' => 'acme@valorepay.test',
        'nick' => 'Acme',
    ]);

    $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    expect(DB::table('customers')->count())->toBe(0);
    Mail::assertNothingSent();
});

it('rejects tokens without the admin ability', function (): void {
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/admin/customers', [
        'type' => 'B',
        'email' => 'acme@valorepay.test',
        'nick' => 'Acme',
    ]);

    $response->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    expect(DB::table('customers')->count())->toBe(0);
    Mail::assertNothingSent();
});

it('records the Didit verification session of the new customer', function (): void {
    $this->withToken($this->token)->postJson('/api/v1/admin/customers', [
        'type' => 'B',
        'email' => 'acme@valorepay.test',
        'nick' => 'Acme',
    ])->assertCreated();

    $customerId = DB::table('customers')->where('email', 'acme@valorepay.test')->value('id');
    $this->assertDatabaseHas('kyc_verifs', [
        'provider' => 'didit',
        'session_id' => FakeIdentityVerificationGateway::SESSION_ID,
        'customer_id' => $customerId,
        'status' => 'Not Started',
    ]);
});

it('records the created customer as target with its non-sensitive values', function (): void {
    $this->withToken($this->token)->postJson('/api/v1/admin/customers', [
        'type' => 'C',
        'email' => 'alex.garcia@valorepay.test',
        'first_name' => 'Alex',
        'last_name' => 'Garcia',
        'dob' => '1990-05-15',
        'gender' => 'not_specified',
        'is_pep' => true,
    ])->assertCreated();

    $customerId = DB::table('customers')->where('email', 'alex.garcia@valorepay.test')->value('id');
    $entry = DB::table('audit_system')->where('action', 'customer_created')->sole();

    expect($entry->target_type)->toBe('customer')
        ->and($entry->target_id)->toBe($customerId)
        ->and($entry->old_values)->toBeNull()
        ->and(json_decode($entry->new_values, true))->toBe([
            'type' => 'C',
            'email' => 'alex.garcia@valorepay.test',
            'active' => false,
            'transfer' => false,
        ]);
});

function clientBody(string $dob): array
{
    return [
        'type' => 'C',
        'email' => 'alex.garcia@valorepay.test',
        'first_name' => 'Alex',
        'last_name' => 'Garcia',
        'dob' => $dob,
        'gender' => 'not_specified',
        'is_pep' => false,
    ];
}

it('returns 422 CUSTOMER_UNDERAGE for a type C customer under 18 without creating anything', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/customers', clientBody('2008-11-09'));

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'CUSTOMER_UNDERAGE')
        ->assertJsonPath('message', 'The customer must be at least 18 years old.');
    expect(DB::table('customers')->count())->toBe(0)
        ->and(DB::table('audit_system')->count())->toBe(0);
});

it('creates a type C customer that turns 18 today', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));

    $this->withToken($this->token)->postJson('/api/v1/admin/customers', clientBody('2008-11-08'))->assertCreated();
});
