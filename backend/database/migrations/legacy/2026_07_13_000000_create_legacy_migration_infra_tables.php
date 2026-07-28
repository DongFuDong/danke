<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legacy_migration_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_no', 64);
            $table->string('source_system', 24);
            $table->string('batch_name', 255);
            $table->string('migration_scope', 64)->default('full');
            $table->string('status', 32)->default('prepared');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('source_snapshot_ref', 255)->nullable();
            $table->json('summary_payload')->nullable();
            $table->timestamps();

            $table->unique('batch_no', 'uk_legacy_migration_batches_no');
            $table->index(['source_system', 'status'], 'idx_legacy_migration_batches_source_status');
        });

        Schema::create('legacy_table_registry', function (Blueprint $table): void {
            $table->id();
            $table->string('source_system', 24);
            $table->string('legacy_table', 64);
            $table->string('module_code', 64);
            $table->string('target_table', 64);
            $table->unsignedInteger('migration_order')->default(0);
            $table->string('pk_field', 64)->default('id');
            $table->string('remark', 255)->nullable();
            $table->timestamps();

            $table->unique(['source_system', 'legacy_table', 'target_table'], 'uk_legacy_table_registry');
            $table->index(['module_code', 'migration_order'], 'idx_legacy_table_registry_module_order');
        });

        Schema::create('legacy_row_mappings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('migration_batch_id');
            $table->string('source_system', 24);
            $table->string('legacy_table', 64);
            $table->string('legacy_pk', 96);
            $table->string('legacy_code', 96)->nullable();
            $table->string('target_table', 64);
            $table->string('target_pk', 96)->nullable();
            $table->string('target_code', 96)->nullable();
            $table->string('migration_status', 32)->default('mapped');
            $table->json('source_snapshot')->nullable();
            $table->json('transform_snapshot')->nullable();
            $table->timestamps();

            $table->unique(['source_system', 'legacy_table', 'legacy_pk', 'target_table'], 'uk_legacy_row_mappings_source');
            $table->index(['migration_batch_id', 'migration_status'], 'idx_legacy_row_mappings_batch_status');
            $table->foreign('migration_batch_id', 'fk_legacy_row_mappings_batch_id')
                ->references('id')
                ->on('legacy_migration_batches');
        });

        Schema::create('legacy_relation_maps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('migration_batch_id');
            $table->string('relation_code', 64);
            $table->string('left_legacy_table', 64);
            $table->string('left_legacy_pk', 96);
            $table->string('right_legacy_table', 64);
            $table->string('right_legacy_pk', 96);
            $table->string('target_table', 64)->nullable();
            $table->string('target_pk', 96)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['migration_batch_id', 'relation_code'], 'idx_legacy_relation_maps_batch_code');
            $table->foreign('migration_batch_id', 'fk_legacy_relation_maps_batch_id')
                ->references('id')
                ->on('legacy_migration_batches');
        });

        Schema::create('legacy_reconciliation_issues', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('migration_batch_id');
            $table->string('issue_type', 64);
            $table->string('severity', 16)->default('medium');
            $table->string('legacy_table', 64);
            $table->string('legacy_pk', 96)->nullable();
            $table->string('target_table', 64)->nullable();
            $table->string('target_pk', 96)->nullable();
            $table->string('issue_summary', 255);
            $table->json('issue_detail')->nullable();
            $table->string('resolved_status', 32)->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_note', 255)->nullable();
            $table->timestamps();

            $table->index(['migration_batch_id', 'resolved_status'], 'idx_legacy_reconciliation_issues_batch_status');
            $table->index(['legacy_table', 'legacy_pk'], 'idx_legacy_reconciliation_issues_legacy_ref');
            $table->foreign('migration_batch_id', 'fk_legacy_reconciliation_issues_batch_id')
                ->references('id')
                ->on('legacy_migration_batches');
        });

        Schema::create('legacy_cutover_checkpoints', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('migration_batch_id');
            $table->string('checkpoint_code', 64);
            $table->string('checkpoint_name', 255);
            $table->string('scope_type', 32)->default('global');
            $table->decimal('expected_value', 18, 4)->nullable();
            $table->decimal('actual_value', 18, 4)->nullable();
            $table->string('comparison_result', 32)->default('pending');
            $table->json('detail_payload')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->unique(['migration_batch_id', 'checkpoint_code'], 'uk_legacy_cutover_checkpoints_batch_code');
            $table->index(['migration_batch_id', 'checkpoint_code'], 'idx_legacy_cutover_checkpoints_batch_code');
            $table->foreign('migration_batch_id', 'fk_legacy_cutover_checkpoints_batch_id')
                ->references('id')
                ->on('legacy_migration_batches');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_cutover_checkpoints');
        Schema::dropIfExists('legacy_reconciliation_issues');
        Schema::dropIfExists('legacy_relation_maps');
        Schema::dropIfExists('legacy_row_mappings');
        Schema::dropIfExists('legacy_table_registry');
        Schema::dropIfExists('legacy_migration_batches');
    }
};
