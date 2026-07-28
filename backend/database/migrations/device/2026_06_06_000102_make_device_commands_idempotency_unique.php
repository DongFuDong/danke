<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_commands', function (Blueprint $table): void {
            $table->dropIndex('idx_device_commands_idempotency');
            $table->unique('idempotency_key', 'uk_device_commands_idempotency');
        });
    }

    public function down(): void
    {
        Schema::table('device_commands', function (Blueprint $table): void {
            $table->dropUnique('uk_device_commands_idempotency');
            $table->index('idempotency_key', 'idx_device_commands_idempotency');
        });
    }
};
