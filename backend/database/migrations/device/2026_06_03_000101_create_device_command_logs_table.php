<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_command_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('command_id')->nullable();
            $table->string('command_no', 64);
            $table->string('log_type', 32);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('message')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->index(['command_no', 'created_at'], 'idx_device_command_logs_no_time');
            $table->index('command_id', 'idx_device_command_logs_command');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_command_logs');
    }
};
