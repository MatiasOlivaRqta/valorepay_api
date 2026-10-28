<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

it('returns 500 INTERNAL_ERROR without internal details for an unexpected exception', function (): void {
    Route::get('api/v1/test/unexpected-error', function (): never {
        throw new RuntimeException('SQLSTATE[42P01]: relation "secret_table" does not exist');
    });

    $response = $this->getJson('/api/v1/test/unexpected-error');

    $response->assertInternalServerError()
        ->assertExactJson([
            'message' => 'Internal server error.',
            'data' => null,
            'code' => 'INTERNAL_ERROR',
        ]);
});

it('keeps 404 for an unknown API route', function (): void {
    $this->getJson('/api/v1/does-not-exist')->assertNotFound();
});
