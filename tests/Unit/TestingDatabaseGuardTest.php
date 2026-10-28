<?php

declare(strict_types=1);

use Tests\TestCase;

it('refuses to run tests against a database that is not a test database', function (string $database): void {
    TestCase::ensureTestingDatabase($database);
})->with([
    'dev database' => 'valorepay',
    'test suffix in the middle' => 'valorepay_test_backup',
])->throws(RuntimeException::class);

it('allows a database whose name ends in _test', function (): void {
    TestCase::ensureTestingDatabase('valorepay_test');

    expect(true)->toBeTrue();
});
