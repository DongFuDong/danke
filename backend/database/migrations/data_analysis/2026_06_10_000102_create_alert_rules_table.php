<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_code', 64);
            $table->string('rule_name', 128);
            $table->string('rule_type', 32);
            $table->string('subject_type', 32);
            $table->string('severity', 32)->default('warning');
            $table->string('status', 32)->default('active');
            $table->json('config_json')->nullable();
            $table->timestamps();

            $table->unique('rule_code', 'uk_alert_rules_code');
            $table->index(['status', 'subject_type'], 'idx_alert_rules_status_subject');
        });

        DB::table('alert_rules')->insert([
            [
                'rule_code' => 'revenue_drop_anomaly',
                'rule_name' => '营收异常预警',
                'rule_type' => 'threshold',
                'subject_type' => 'store',
                'severity' => 'warning',
                'status' => 'active',
                'config_json' => json_encode([
                    'baseline_days' => 7,
                    'minimum_effective_days' => 3,
                    'minimum_baseline_revenue' => 100.00,
                    'trigger_ratio' => 0.70,
                    'critical_ratio' => 0.50,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'device_offline_alert',
                'rule_name' => '设备离线预警',
                'rule_type' => 'threshold',
                'subject_type' => 'store',
                'severity' => 'warning',
                'status' => 'active',
                'config_json' => json_encode([
                    'minimum_offline_devices' => 1,
                    'trigger_online_rate' => 0.95,
                    'critical_online_rate' => 0.85,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'low_room_utilization_reminder',
                'rule_name' => '低使用率房间提醒',
                'rule_type' => 'threshold',
                'subject_type' => 'room',
                'severity' => 'warning',
                'status' => 'active',
                'config_json' => json_encode([
                    'trigger_utilization_rate' => 0.10,
                    'published_only' => true,
                    'enabled_only' => true,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_rules');
    }
};
