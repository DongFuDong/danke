<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_rule_versions', function (Blueprint $table): void {
            // Rule versions are the frozen truth hit by orders, payments, refunds, and withdrawals.
            $table->id();
            $table->unsignedBigInteger('rule_id')->comment('settlement_rules.id');
            $table->string('rule_code', 64)->comment('Rule code snapshot');
            $table->unsignedInteger('version_no')->comment('Monotonic version number');
            $table->string('version_tag', 96)->comment('Readable tag such as default-agent-rule-v3');
            $table->string('status', 32)->default('frozen')->comment('draft/frozen/superseded');
            $table->decimal('platform_rate', 8, 4)->default(0)->comment('Platform settlement ratio');
            $table->decimal('franchisee_rate', 8, 4)->default(0)->comment('Franchisee settlement ratio');
            $table->decimal('agent_rate', 8, 4)->default(0)->comment('Agent settlement ratio');
            $table->decimal('withdraw_fee_ratio', 8, 4)->default(0)->comment('Withdrawal fee ratio');
            $table->decimal('agent_withdraw_fee_ratio', 8, 4)->default(0)->comment('Agent withdrawal fee ratio');
            $table->json('effective_range')->nullable()->comment('Optional version hit range');
            $table->json('frozen_payload')->nullable()->comment('Frozen payload snapshot');
            $table->unsignedBigInteger('legacy_com_id')->nullable()->comment('Legacy trace: hy_com.id');
            $table->unsignedBigInteger('legacy_staff_store_id')->nullable()->comment('Legacy trace: hy_staff_store.id');
            $table->timestamps();

            $table->unique(['rule_id', 'version_no'], 'uk_settlement_rule_versions_rule_version');
            $table->unique('version_tag', 'uk_settlement_rule_versions_tag');
            $table->index('rule_id', 'idx_settlement_rule_versions_rule');
            $table->index('rule_code', 'idx_settlement_rule_versions_code');
            $table->index('status', 'idx_settlement_rule_versions_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_rule_versions');
    }
};
