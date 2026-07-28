<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_operation_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('operator_type', 32);
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('operator_name', 64)->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('command_no', 64)->nullable();
            $table->string('action_code', 64);
            $table->string('target_type', 32)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('status', 32)->default('accepted');
            $table->text('note')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'occurred_at'], 'idx_device_ops_logs_device_time');
            $table->index(['operator_type', 'operator_id'], 'idx_device_ops_logs_operator');
            $table->index('command_no', 'idx_device_ops_logs_command_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_operation_logs');
    }
};
