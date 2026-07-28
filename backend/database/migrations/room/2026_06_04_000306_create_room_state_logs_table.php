<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_state_logs', function (Blueprint $table): void {
            // Room state audit:
            // - every state mutation must append a log row
            // - source of truth for historical replay and compliance checks
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('store_id');
            $table->string('from_status', 32);
            $table->string('to_status', 32);
            $table->string('action', 64);
            $table->string('action_type', 16)->default('system');
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('current_order_id')->nullable();
            $table->unsignedBigInteger('state_version');
            $table->string('operator_type', 32)->default('system');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('source', 64)->default('room_state_service');
            $table->string('trace_id', 64)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index('room_id', 'idx_room_state_logs_room');
            $table->index('store_id', 'idx_room_state_logs_store');
            $table->index('action', 'idx_room_state_logs_action');
            $table->index('source', 'idx_room_state_logs_source');
            $table->index('trace_id', 'idx_room_state_logs_trace_id');
            $table->index('occurred_at', 'idx_room_state_logs_occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_state_logs');
    }
};
