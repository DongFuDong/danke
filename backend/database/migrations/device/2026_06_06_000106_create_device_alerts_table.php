<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_alerts', function (Blueprint $table): void {
            $table->id();
            $table->string('alert_type', 64);
            $table->string('alert_level', 32);
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('command_no', 64)->nullable();
            $table->string('receipt_no', 128)->nullable();
            $table->text('message')->nullable();
            $table->json('context_json')->nullable();
            $table->boolean('escalated')->default(false);
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['alert_type', 'alert_level'], 'idx_device_alerts_type_level');
            $table->index('device_id', 'idx_device_alerts_device_id');
            $table->index('command_no', 'idx_device_alerts_command_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_alerts');
    }
};
