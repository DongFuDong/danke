<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_alert_events', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_code', 64);
            $table->string('metric_code', 64);
            $table->string('metric_value', 64);
            $table->string('status', 32)->default('triggered');
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index('rule_code', 'idx_analysis_alert_events_rule');
            $table->index('metric_code', 'idx_analysis_alert_events_metric');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_alert_events');
    }
};
