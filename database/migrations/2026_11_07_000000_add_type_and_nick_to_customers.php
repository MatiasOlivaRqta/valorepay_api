<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('type')->default('C');
            $table->string('nick')->nullable();
            $table->string('first_name')->nullable()->change();
            $table->string('last_name')->nullable()->change();
            $table->date('dob')->nullable()->change();
            $table->string('gender')->nullable()->change();
        });

        DB::statement('CREATE INDEX customers_nick_trgm_index ON customers USING GIN (nick gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS customers_nick_trgm_index');

        DB::table('customers')->where('type', 'B')->delete();

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn(['type', 'nick']);
            $table->string('first_name')->nullable(false)->change();
            $table->string('last_name')->nullable(false)->change();
            $table->date('dob')->nullable(false)->change();
            $table->string('gender')->nullable(false)->change();
        });
    }
};
