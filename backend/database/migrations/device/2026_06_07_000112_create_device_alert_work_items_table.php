<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_alert_work_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_alert_id')->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('alert_code', 64);
            $table->string('alert_level', 32);
            $table->string('status', 32)->default('pending');
            $table->text('summary')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->string('assigned_name', 64)->nullable();
            $table->string('ignored_reason', 128)->nullable();
            $table->string('closed_note', 255)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->index(['status', 'alert_level'], 'idx_device_alert_work_items_status_level');
            $table->index('device_id', 'idx_device_alert_work_items_device');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_alert_work_items');
    }
};
