<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('order_no', 64)->nullable();
            $table->unsignedBigInteger('alert_work_item_id')->nullable();
            $table->unsignedBigInteger('media_record_id')->nullable();
            $table->unsignedBigInteger('access_record_id')->nullable();
            $table->string('log_type', 64);
            $table->string('source_type', 64)->nullable();
            $table->string('source_id', 128)->nullable();
            $table->string('status_code', 64)->nullable();
            $table->text('message')->nullable();
            $table->string('projection_key', 160)->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'occurred_at'], 'idx_device_logs_device_time');
            $table->index(['store_id', 'room_id'], 'idx_device_logs_store_room');
            $table->index('order_no', 'idx_device_logs_order_no');
            $table->index('log_type', 'idx_device_logs_log_type');
            $table->unique('projection_key', 'uk_device_logs_projection_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_logs');
    }
};
