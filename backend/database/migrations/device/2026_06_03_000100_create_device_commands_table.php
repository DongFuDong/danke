<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_commands', function (Blueprint $table): void {
            $table->id();
            $table->string('command_no', 64);
            $table->string('command_type', 32);
            $table->string('gateway_code', 32);
            $table->string('request_source', 128);
            $table->string('status', 32);
            $table->string('idempotency_key', 128)->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('order_no', 64)->nullable();
            $table->json('business_payload_json')->nullable();
            $table->json('command_payload_json')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->unique('command_no', 'uk_device_commands_no');
            $table->index('status', 'idx_device_commands_status');
            $table->index(['device_id', 'status'], 'idx_device_commands_device_status');
            $table->index(['order_id', 'created_at'], 'idx_device_commands_order_time');
            $table->index('idempotency_key', 'idx_device_commands_idempotency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_commands');
    }
};
