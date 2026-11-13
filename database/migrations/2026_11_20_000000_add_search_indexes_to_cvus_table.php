<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX cvus_cvu_trgm_index ON cvus USING GIN (cvu gin_trgm_ops)');
        DB::statement('CREATE INDEX cvus_alias_trgm_index ON cvus USING GIN (alias gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS cvus_cvu_trgm_index');
        DB::statement('DROP INDEX IF EXISTS cvus_alias_trgm_index');
    }
};
