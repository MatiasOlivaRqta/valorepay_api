<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX fees_one_active_per_combination ON fees (customer_id, cvu_id, type, method) NULLS NOT DISTINCT WHERE active');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS fees_one_active_per_combination');
    }
};
