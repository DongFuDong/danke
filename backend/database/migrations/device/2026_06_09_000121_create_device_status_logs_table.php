<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('online_status', 32)->default('unknown');
            $table->string('source_type', 32)->default('manual');
            $table->string('event_code', 64)->default('status_reported');
            $table->string('message', 255)->nullable();
            $table->json('payload')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'occurred_at'], 'idx_device_status_logs_device_occurred');
            $table->index(['store_id', 'room_id'], 'idx_device_status_logs_store_room');
            $table->index(['online_status', 'occurred_at'], 'idx_device_status_logs_online_occurred');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_status_logs');
    }
};
