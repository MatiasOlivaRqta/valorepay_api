<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement("CREATE INDEX customers_full_name_trgm_index ON customers USING GIN ((first_name || ' ' || last_name) gin_trgm_ops)");
        DB::statement('CREATE INDEX customers_email_trgm_index ON customers USING GIN (email gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS customers_full_name_trgm_index');
        DB::statement('DROP INDEX IF EXISTS customers_email_trgm_index');
        DB::statement('DROP EXTENSION IF EXISTS pg_trgm');
    }
};
