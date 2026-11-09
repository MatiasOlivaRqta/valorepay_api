<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fees', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('customer_id')->nullable();
            $table->uuid('cvu_id')->nullable();
            $table->string('type');
            $table->string('method');
            $table->unsignedInteger('fee_percentage');
            $table->unsignedBigInteger('fee_fix');
            $table->boolean('active');
            $table->uuid('requested_by');
            $table->timestamps();
            $table->index(['customer_id', 'cvu_id', 'type', 'method', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fees');
    }
};
