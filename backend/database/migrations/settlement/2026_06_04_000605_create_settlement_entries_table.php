<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_entries', function (Blueprint $table): void {
            // Legacy hy_com_commission mapping:
            // - old commission rows become append-only settlement facts
            // - later posting into franchisee_wallet_transactions must stay separate
            $table->id();
            $table->string('entry_no', 64)->comment('Readable settlement entry number');
            $table->string('entry_type', 32)->comment('order_completion/refund_reversal/manual_adjustment');
            $table->string('status', 32)->default('draft')->comment('draft/pending_posting/posted/pending_reversal/reversed');
            $table->unsignedBigInteger('franchisee_id')->nullable()->comment('Beneficiary franchisee');
            $table->unsignedBigInteger('agent_franchisee_id')->nullable()->comment('Agent beneficiary franchisee');
            $table->unsignedBigInteger('store_id')->nullable()->comment('Store context');
            $table->unsignedBigInteger('rule_id')->nullable()->comment('settlement_rules.id');
            $table->unsignedBigInteger('rule_version_id')->nullable()->comment('settlement_rule_versions.id');
            $table->string('rule_code', 64)->nullable()->comment('Rule code snapshot');
            $table->unsignedInteger('rule_version_no')->nullable()->comment('Frozen rule version number');
            $table->string('order_no', 64)->nullable()->comment('Related order number');
            $table->decimal('gross_amount', 12, 2)->default(0)->comment('Gross business amount');
            $table->decimal('platform_amount', 12, 2)->default(0)->comment('Platform portion');
            $table->decimal('franchisee_amount', 12, 2)->default(0)->comment('Franchisee portion');
            $table->decimal('agent_amount', 12, 2)->default(0)->comment('Agent portion');
            $table->string('source_module', 32)->nullable()->comment('Source module');
            $table->string('source_type', 64)->nullable()->comment('Source type');
            $table->string('source_id', 128)->nullable()->comment('Source identifier');
            $table->unsignedBigInteger('related_entry_id')->nullable()->comment('Reversal target entry id');
            $table->json('metadata')->nullable()->comment('Reserved metadata snapshot');
            $table->timestamps();

            $table->unique('entry_no', 'uk_settlement_entries_no');
            $table->index('entry_type', 'idx_settlement_entries_type');
            $table->index('status', 'idx_settlement_entries_status');
            $table->index('franchisee_id', 'idx_settlement_entries_franchisee');
            $table->index('agent_franchisee_id', 'idx_settlement_entries_agent');
            $table->index('rule_version_id', 'idx_settlement_entries_rule_version');
            $table->index('source_module', 'idx_settlement_entries_source_module');
            $table->index('source_type', 'idx_settlement_entries_source_type');
            $table->index('source_id', 'idx_settlement_entries_source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_entries');
    }
};
