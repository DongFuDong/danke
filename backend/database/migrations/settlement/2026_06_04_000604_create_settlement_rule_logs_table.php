<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_rule_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('rule_id')->nullable()->comment('settlement_rules.id');
            $table->unsignedBigInteger('rule_version_id')->nullable()->comment('settlement_rule_versions.id');
            $table->string('rule_code', 64)->comment('Rule code snapshot');
            $table->string('action', 32)->comment('created/freeze_version/activated/disabled');
            $table->unsignedBigInteger('operator_user_id')->nullable()->comment('Operator id');
            $table->json('before_snapshot')->nullable()->comment('Before state');
            $table->json('after_snapshot')->nullable()->comment('After state');
            $table->text('remark')->nullable()->comment('Operation remark');
            $table->timestamp('occurred_at')->useCurrent()->comment('Operation time');
            $table->timestamps();

            $table->index('rule_id', 'idx_settlement_rule_logs_rule');
            $table->index('rule_version_id', 'idx_settlement_rule_logs_version');
            $table->index('rule_code', 'idx_settlement_rule_logs_code');
            $table->index('action', 'idx_settlement_rule_logs_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_rule_logs');
    }
};
