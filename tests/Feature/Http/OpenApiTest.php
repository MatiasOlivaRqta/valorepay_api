<?php

declare(strict_types=1);

beforeEach(function (): void {
    $path = storage_path('framework/testing/openapi-test.json');
    $this->artisan('scramble:export', ['--path' => $path])->assertSuccessful();
    $this->spec = json_decode((string) file_get_contents($path), true);
    unlink($path);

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
    $schema = ($this->errorSchema)($path, $method, $status);

    expect($schema['properties'])->toHaveKeys(['message', 'data', 'code'])
        ->and(json_encode($schema['properties']['code']))->toContain("\"{$code}\"");
})->with([
    'login with invalid credentials' => ['/admin/auth/login', 'post', '401', 'INVALID_CREDENTIALS'],
    'login with invalid input' => ['/admin/auth/login', 'post', '422', 'VALIDATION_ERROR'],
    'me without a valid session' => ['/admin/me', 'get', '401', 'UNAUTHENTICATED'],
    'me with a token without the admin ability' => ['/admin/me', 'get', '403', 'FORBIDDEN'],
    'logout with a token without the admin ability' => ['/admin/auth/logout', 'post', '403', 'FORBIDDEN'],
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
    'login' => ['/admin/auth/login', 'post', ['token', 'expires_at']],
    'me' => ['/admin/me', 'get', ['id', 'name', 'email']],
]);
