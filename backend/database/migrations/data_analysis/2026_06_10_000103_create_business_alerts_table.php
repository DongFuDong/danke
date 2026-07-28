<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_alerts', function (Blueprint $table): void {
            $table->id();
            $table->string('alert_key', 128);
            $table->string('rule_code', 64);
            $table->string('subject_type', 32);
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('severity', 32)->default('warning');
            $table->string('status', 32)->default('pending');
            $table->string('title', 191);
            $table->string('summary', 255)->nullable();
            $table->timestamp('first_detected_at')->nullable();
            $table->timestamp('last_detected_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->date('latest_stat_date')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique('alert_key', 'uk_business_alerts_key');
            $table->index(['status', 'severity'], 'idx_business_alerts_status_severity');
            $table->index(['rule_code', 'latest_stat_date'], 'idx_business_alerts_rule_date');
            $table->index(['store_id', 'room_id'], 'idx_business_alerts_store_room');
            $table->index(['subject_type', 'subject_id'], 'idx_business_alerts_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_alerts');
    }
};
