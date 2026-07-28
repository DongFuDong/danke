<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_agent_relations', function (Blueprint $table): void {
            // Legacy hy_com mapping:
            // - hy_com.agent_id -> parent_franchisee_id
            // - hy_com.id -> child_franchisee_id
            // - agent relation truth must not stay mixed with wallet balance or settlement rate columns.
            $table->id();
            $table->string('relation_no', 64)->comment('Readable agent relation number');
            $table->unsignedBigInteger('parent_franchisee_id')->comment('Agent-side franchisee');
            $table->unsignedBigInteger('child_franchisee_id')->comment('Child franchisee');
            $table->string('status', 32)->default('active')->comment('draft/active/disabled/expired');
            $table->unsignedBigInteger('rule_id')->nullable()->comment('settlement_rules.id');
            $table->unsignedBigInteger('current_rule_version_id')->nullable()->comment('settlement_rule_versions.id');
            $table->date('effective_from')->nullable()->comment('Relation effective date');
            $table->date('effective_to')->nullable()->comment('Relation end date');
            $table->unsignedBigInteger('legacy_com_id')->nullable()->comment('Legacy trace: hy_com.id');
            $table->json('metadata')->nullable()->comment('Reserved relation metadata');
            $table->timestamps();

            $table->unique('relation_no', 'uk_franchisee_agent_relations_no');
            $table->index('parent_franchisee_id', 'idx_franchisee_agent_relations_parent');
            $table->index('child_franchisee_id', 'idx_franchisee_agent_relations_child');
            $table->index('status', 'idx_franchisee_agent_relations_status');
            $table->index('rule_id', 'idx_franchisee_agent_relations_rule');
            $table->index('current_rule_version_id', 'idx_franchisee_agent_relations_rule_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_agent_relations');
    }
};
