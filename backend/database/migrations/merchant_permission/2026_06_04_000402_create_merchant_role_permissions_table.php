<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_role_permissions', function (Blueprint $table): void {
            // Draft permission relation:
            // - role grants menu visibility and action permissions separately
            // - old hy_staff_auth.auth numeric codes must not be stored here
            $table->id();
            $table->unsignedBigInteger('role_id')->comment('merchant_roles.id');
            $table->unsignedBigInteger('permission_id')->comment('merchant_permissions.id');
            $table->string('grant_source', 32)->default('role')->comment('role/manual/migrated');
            $table->timestamps();

            $table->unique(['role_id', 'permission_id'], 'uk_merchant_role_permissions_unique');
            $table->index('role_id', 'idx_merchant_role_permissions_role');
            $table->index('permission_id', 'idx_merchant_role_permissions_permission');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_role_permissions');
    }
};
