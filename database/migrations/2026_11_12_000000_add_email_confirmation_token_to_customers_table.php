<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('email_confirmation_token', 64)->nullable()->unique();
            $table->timestamp('email_confirmation_token_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropUnique(['email_confirmation_token']);
            $table->dropColumn(['email_confirmation_token', 'email_confirmation_token_expires_at']);
        });
    }
};
