<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function customerSearchIndexes(): array
{
    return DB::table('pg_indexes')
        ->where('tablename', 'customers')
        ->where('indexdef', 'like', '%USING gin%')
        ->where('indexdef', 'like', '%gin_trgm_ops%')
        ->pluck('indexdef')
        ->all();
}

it('creates trigram indexes for the full name, the email and the nick', function (): void {
    $indexes = customerSearchIndexes();

    expect($indexes)->toHaveCount(3)
        ->and(implode(' ', $indexes))->toContain('first_name', 'last_name', 'email', 'nick');
});

it('removes the search indexes when the migration is reverted', function (): void {
    (require database_path('migrations/2026_11_20_000000_add_search_indexes_to_cvus_table.php'))->down();
    (require database_path('migrations/2026_11_07_000000_add_type_and_nick_to_customers.php'))->down();
    $migration = require database_path('migrations/2026_11_06_000000_add_customer_search_indexes.php');

    $migration->down();

    expect(customerSearchIndexes())->toBeEmpty();
});
