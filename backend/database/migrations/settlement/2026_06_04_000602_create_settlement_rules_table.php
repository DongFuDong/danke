<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_rules', function (Blueprint $table): void {
            // Legacy mapping draft:
            // - hy_com.sell_ratio / hy_com.agent_sell_ratio must move here and into version snapshots.
            // - hy_staff_store.rate must not remain bound to permission scope rows.
            $table->id();
            $table->string('rule_code', 64)->comment('Readable settlement rule code');
            $table->string('rule_name', 128)->comment('Display name');
            $table->string('status', 32)->default('draft')->comment('draft/active/disabled/archived');
            $table->string('rule_scope', 32)->default('franchisee')->comment('platform/franchisee/agent/store');
            $table->unsignedBigInteger('franchisee_id')->nullable()->comment('Optional owning franchisee');
            $table->unsignedBigInteger('agent_franchisee_id')->nullable()->comment('Optional agent franchisee');
            $table->unsignedBigInteger('current_version_id')->nullable()->comment('settlement_rule_versions.id');
            $table->text('description')->nullable()->comment('Rule description');
            $table->timestamps();

            $table->unique('rule_code', 'uk_settlement_rules_code');
            $table->index('status', 'idx_settlement_rules_status');
            $table->index('rule_scope', 'idx_settlement_rules_scope');
            $table->index('franchisee_id', 'idx_settlement_rules_franchisee');
            $table->index('agent_franchisee_id', 'idx_settlement_rules_agent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_rules');
    }
};
