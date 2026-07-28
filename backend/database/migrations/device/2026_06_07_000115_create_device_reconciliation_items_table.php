<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_reconciliation_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('run_id');
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('command_no', 64)->nullable();
            $table->unsignedBigInteger('alert_work_item_id')->nullable();
            $table->string('anomaly_code', 64);
            $table->string('severity', 32)->default('warning');
            $table->string('status', 32)->default('open');
            $table->text('summary')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->index(['run_id', 'anomaly_code'], 'idx_device_reconciliation_items_run_anomaly');
            $table->index('device_id', 'idx_device_reconciliation_items_device');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_reconciliation_items');
    }
};
