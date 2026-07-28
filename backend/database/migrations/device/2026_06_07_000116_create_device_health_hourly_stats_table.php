<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_health_hourly_stats', function (Blueprint $table): void {
            $table->id();
            $table->string('scope_type', 32);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->timestamp('stat_hour');
            $table->unsignedInteger('total_devices')->default(0);
            $table->unsignedInteger('online_devices')->default(0);
            $table->unsignedInteger('offline_devices')->default(0);
            $table->unsignedInteger('warning_alerts')->default(0);
            $table->unsignedInteger('critical_alerts')->default(0);
            $table->unsignedInteger('timeout_commands')->default(0);
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique(['scope_type', 'scope_id', 'stat_hour'], 'uk_device_health_hourly_scope_hour');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_health_hourly_stats');
    }
};
