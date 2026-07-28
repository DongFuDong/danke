<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_status_projections', function (Blueprint $table): void {
            // Projection draft:
            // - board views and room lists must fetch current runtime state here
            // - current_state/current_order_id/state_version are maintained by RoomStateProjectionUpdater
            $table->unsignedBigInteger('room_id')->primary();
            $table->unsignedBigInteger('store_id');
            $table->string('current_state', 32)->default('IDLE');
            $table->unsignedBigInteger('current_order_id')->nullable();
            $table->unsignedBigInteger('state_version')->default(0);
            $table->string('last_action', 64)->nullable();
            $table->string('source', 64)->default('room_state_projection');
            $table->string('last_operator_type', 32)->nullable();
            $table->unsignedBigInteger('last_operator_id')->nullable();
            $table->timestamp('last_changed_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('store_id', 'idx_room_status_projections_store');
            $table->index('current_state', 'idx_room_status_projections_state');
            $table->index('current_order_id', 'idx_room_status_projections_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_status_projections');
    }
};
