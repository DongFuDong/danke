<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_alert_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_code', 64);
            $table->string('metric_code', 64);
            $table->decimal('threshold', 12, 2)->default(0);
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique('rule_code', 'uk_analysis_alert_rules_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_alert_rules');
    }
};
