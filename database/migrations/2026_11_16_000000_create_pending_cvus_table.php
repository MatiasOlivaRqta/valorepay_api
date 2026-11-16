<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_cvus', function (Blueprint $table): void {
            $table->uuid('customer_id')->primary();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->string('status');
            $table->unsignedInteger('attempts');
            $table->timestamp('last_attempt_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_cvus');
    }
};
