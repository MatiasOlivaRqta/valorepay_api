<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('customer_id')->index();
            $table->uuid('source_cvu_id')->index();
            $table->string('destination_cvu', 22);
            $table->string('destination_alias')->nullable();
            $table->string('destination_cuit', 11);
            $table->bigInteger('amount_in_cents');
            $table->string('status');
            $table->string('bank_transfer_id')->nullable();
            $table->string('idempotency_key', 100);
            $table->string('request_hash', 64);
            $table->timestamps();
            $table->unique(['customer_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
