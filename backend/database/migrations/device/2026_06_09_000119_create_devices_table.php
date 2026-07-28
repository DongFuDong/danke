<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->string('device_no', 64);
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('device_protocol_id')->nullable();
            $table->string('name', 128);
            $table->string('device_kind', 32)->default('unknown');
            $table->string('device_type', 32)->default('unknown');
            $table->string('device_type_code', 64)->default('unknown');
            $table->string('status', 32)->default('active');
            $table->string('online_status', 32)->default('unknown');
            $table->string('gateway_type_code', 64)->default('none');
            $table->string('protocol_profile_code', 64)->default('none');
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->unsignedBigInteger('gateway_device_id')->nullable();
            $table->string('serial_no', 64)->nullable();
            $table->string('external_device_id', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique('device_no', 'uk_devices_no');
            $table->index(['store_id', 'status'], 'idx_devices_store_status');
            $table->index(['store_id', 'online_status'], 'idx_devices_store_online');
            $table->index(['device_type_code', 'status'], 'idx_devices_type_status');
            $table->index('device_protocol_id', 'idx_devices_protocol');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
