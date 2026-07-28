<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_health_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->string('scope_type', 32);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->date('stat_date');
            $table->unsignedInteger('total_devices')->default(0);
            $table->decimal('online_rate', 6, 4)->default(0);
            $table->unsignedInteger('recovered_alerts')->default(0);
            $table->unsignedInteger('ignored_alerts')->default(0);
            $table->unsignedInteger('reconciliation_anomalies')->default(0);
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique(['scope_type', 'scope_id', 'stat_date'], 'uk_device_health_daily_scope_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_health_daily_stats');
    }
};
