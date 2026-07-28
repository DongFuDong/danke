<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_binds', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->string('binding_type', 32)->default('room');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('public_area_code', 64)->nullable();
            $table->boolean('active_flag')->default(true);
            $table->timestamp('bound_at')->nullable();
            $table->timestamp('unbound_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'binding_type', 'active_flag'], 'idx_device_binds_device_type_active');
            $table->index(['store_id', 'room_id'], 'idx_device_binds_store_room');
            $table->index(['room_id', 'active_flag'], 'idx_device_binds_room_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_binds');
    }
};
