<?php

declare(strict_types=1);

function exportedOpenApiSpec(mixed $test): array
{
    static $spec = null;

    if ($spec === null) {
        $path = storage_path('framework/testing/openapi-test.json');
        $test->artisan('scramble:export', ['--path' => $path])->assertSuccessful();
        $spec = json_decode((string) file_get_contents($path), true);
        unlink($path);
    }

    return $spec;
}

beforeEach(function (): void {
    $this->spec = exportedOpenApiSpec($this);

    $this->errorSchema = function (string $path, string $method, string $status): array {
        $response = $this->spec['paths'][$path][$method]['responses'][$status] ?? null;
        expect($response)->not->toBeNull("{$method} {$path} does not document a {$status} response");

        if (isset($response['$ref'])) {
            $response = $this->spec['components']['responses'][basename($response['$ref'])];
        }

        return $response['content']['application/json']['schema'];
    };
});

it('documents the error responses with the API envelope and their code', function (string $path, string $method, string $status, string $code): void {
    $responseSchema = ($this->errorSchema)($path, $method, $status);
    $schema = collect($responseSchema['anyOf'] ?? [$responseSchema])
        ->first(fn (array $variant): bool => in_array($code, $variant['properties']['code']['enum'] ?? [], true));

    expect($schema)->not->toBeNull("{$method} {$path} {$status} does not document the {$code} code")
        ->and($schema['properties'])->toHaveKeys(['message', 'data', 'code']);
})->with([
    'login with invalid credentials' => ['/admin/auth/login', 'post', '401', 'INVALID_CREDENTIALS'],
    'login with invalid input' => ['/admin/auth/login', 'post', '422', 'VALIDATION_ERROR'],
    'me without a valid session' => ['/admin/me', 'get', '401', 'UNAUTHENTICATED'],
    'me with a token without the admin ability' => ['/admin/me', 'get', '403', 'FORBIDDEN'],
    'logout with a token without the admin ability' => ['/admin/auth/logout', 'post', '403', 'FORBIDDEN'],
    'start two-factor without a valid session' => ['/admin/two-factor', 'post', '401', 'UNAUTHENTICATED'],
    'start two-factor with a token without the two-factor ability' => ['/admin/two-factor', 'post', '403', 'FORBIDDEN'],
    'start two-factor when already enabled' => ['/admin/two-factor', 'post', '409', 'TWO_FACTOR_ALREADY_ENABLED'],
    'confirm two-factor without a valid session' => ['/admin/two-factor/confirm', 'post', '401', 'UNAUTHENTICATED'],
    'confirm two-factor with a token without the two-factor ability' => ['/admin/two-factor/confirm', 'post', '403', 'FORBIDDEN'],
    'confirm two-factor without a started linking' => ['/admin/two-factor/confirm', 'post', '409', 'TWO_FACTOR_NOT_STARTED'],
    'confirm two-factor with a wrong code' => ['/admin/two-factor/confirm', 'post', '422', 'INVALID_TWO_FACTOR_CODE'],
    'confirm two-factor with invalid input' => ['/admin/two-factor/confirm', 'post', '422', 'VALIDATION_ERROR'],
    'two-factor challenge without a valid session' => ['/admin/auth/two-factor', 'post', '401', 'UNAUTHENTICATED'],
    'two-factor challenge with a token without the two-factor ability' => ['/admin/auth/two-factor', 'post', '403', 'FORBIDDEN'],
    'two-factor challenge when two-factor is not enabled' => ['/admin/auth/two-factor', 'post', '409', 'TWO_FACTOR_NOT_ENABLED'],
    'two-factor challenge with a wrong code' => ['/admin/auth/two-factor', 'post', '422', 'INVALID_TWO_FACTOR_CODE'],
    'two-factor challenge with invalid input' => ['/admin/auth/two-factor', 'post', '422', 'VALIDATION_ERROR'],
]);

it('documents the validation errors by field', function (): void {
    $schema = ($this->errorSchema)('/admin/auth/login', 'post', '422');

    expect($schema['properties'])->toHaveKey('errors');
});

it('documents the success data with its resource schema', function (string $path, string $method, array $fields): void {
    $data = $this->spec['paths'][$path][$method]['responses']['200']['content']['application/json']['schema']['properties']['data'];

    if (isset($data['$ref'])) {
        $data = $this->spec['components']['schemas'][basename($data['$ref'])];
    }

    expect($data['properties'] ?? [])->toHaveKeys($fields);
})->with([
    'login' => ['/admin/auth/login', 'post', ['two_factor', 'token', 'expires_at']],
    'me' => ['/admin/me', 'get', ['id', 'name', 'email']],
    'start two-factor' => ['/admin/two-factor', 'post', ['qr_code']],
    'confirm two-factor' => ['/admin/two-factor/confirm', 'post', ['token', 'expires_at']],
    'two-factor challenge' => ['/admin/auth/two-factor', 'post', ['token', 'expires_at']],
]);
