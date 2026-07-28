<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_slots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legacy_source_id')->nullable();
            $table->unsignedBigInteger('legacy_parent_id')->nullable();
            $table->unsignedBigInteger('reservation_id')->nullable();
            $table->string('reservation_no', 64)->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('package_plan_id')->nullable();
            $table->string('status', 32)->default('pending_payment');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->unsignedBigInteger('duration_seconds')->nullable();
            $table->json('amount_snapshot')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('legacy_source_id', 'uk_reservation_slots_legacy_source');
            $table->index('reservation_id', 'idx_reservation_slots_reservation');
            $table->index('room_id', 'idx_reservation_slots_room');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_slots');
    }
};
