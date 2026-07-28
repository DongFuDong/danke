<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_permissions', function (Blueprint $table): void {
            // Legacy hy_staff_auth.auth compatibility:
            // - old numeric auth codes should only remain in migration notes and mapping tables.
            // - readable permission_code replaces scattered numbers in pages and APIs.
            // - menu visibility permissions and action permissions are separated by permission_scope.
            $table->id();
            $table->string('permission_code', 128)->comment('Readable code such as store.view or merchant.menu.store.config');
            $table->string('permission_name', 128)->comment('Display name for permission');
            $table->string('permission_scope', 32)->comment('menu/action/button/export/field');
            $table->string('resource_domain', 64)->nullable()->comment('Domain grouping such as store/order/device');
            $table->string('status', 32)->default('active')->comment('active/disabled');
            $table->text('description')->nullable()->comment('Draft description');
            $table->timestamps();

            $table->unique('permission_code', 'uk_merchant_permissions_code');
            $table->index('permission_scope', 'idx_merchant_permissions_scope');
            $table->index('resource_domain', 'idx_merchant_permissions_domain');
            $table->index('status', 'idx_merchant_permissions_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_permissions');
    }
};
