<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_user_store_scopes', function (Blueprint $table): void {
            // Draft store-scope truth table:
            // - hy_staff_auth.store_id -> store_id / scope_mode
            // - hy_staff_store.staff_id + store_id -> merchant_user_id / store_id
            // - hy_staff_store.rate is kept only as a migration snapshot and must not remain authorization truth
            // - request store_id can narrow visible scope but can never expand it
            // - data_scope_version supports cache invalidation after authorization changes
            $table->id();
            $table->unsignedBigInteger('merchant_user_id')->comment('merchant_users.id from MerchantAccount module');
            $table->string('membership_identifier', 128)->nullable()->comment('Reserved selector for multi-franchisee memberships');
            $table->unsignedBigInteger('franchisee_id')->nullable()->comment('Franchisee context for the scope');
            $table->unsignedBigInteger('store_id')->nullable()->comment('Direct store reference for single-store or row-materialized scopes');
            $table->string('scope_mode', 32)->comment('single_store/multi_store/all_franchisee_stores/agent_authorized_stores');
            $table->string('scope_group_key', 128)->nullable()->comment('Draft grouping key for multi-row scope bundles');
            $table->json('store_ids_snapshot')->nullable()->comment('Optional snapshot for multi-store or agent-authorized visible stores');
            $table->string('authorized_by_type', 32)->nullable()->comment('role/manual/migration/agent');
            $table->unsignedBigInteger('authorized_by_id')->nullable()->comment('Source subject id for the grant');
            $table->unsignedBigInteger('legacy_staff_id')->nullable()->comment('Legacy hy_staff.id trace');
            $table->unsignedBigInteger('legacy_auth_store_id')->nullable()->comment('Legacy hy_staff_auth.store_id trace');
            $table->decimal('legacy_rate_snapshot', 8, 4)->nullable()->comment('Legacy hy_staff_store.rate snapshot only, not permission truth');
            $table->unsignedInteger('data_scope_version')->default(1)->comment('Increment to invalidate cached store visibility');
            $table->string('status', 32)->default('active')->comment('active/disabled/expired');
            $table->timestamps();

            $table->index('merchant_user_id', 'idx_merchant_user_store_scopes_user');
            $table->index('membership_identifier', 'idx_merchant_user_store_scopes_membership');
            $table->index('franchisee_id', 'idx_merchant_user_store_scopes_franchisee');
            $table->index('store_id', 'idx_merchant_user_store_scopes_store');
            $table->index('scope_mode', 'idx_merchant_user_store_scopes_mode');
            $table->index('scope_group_key', 'idx_merchant_user_store_scopes_group');
            $table->index('data_scope_version', 'idx_merchant_user_store_scopes_version');
            $table->index('status', 'idx_merchant_user_store_scopes_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_user_store_scopes');
    }
};
