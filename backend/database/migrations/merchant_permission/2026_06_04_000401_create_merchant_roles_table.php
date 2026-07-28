<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_roles', function (Blueprint $table): void {
            // Draft role model for merchant memberships:
            // - supports store manager / staff / cleaner / agent admin style role bundles
            // - menu permissions and interface permissions will attach through merchant_role_permissions
            $table->id();
            $table->string('role_code', 64)->comment('Readable role code');
            $table->string('role_name', 128)->comment('Role display name');
            $table->string('role_scope', 32)->default('merchant')->comment('merchant/platform/system');
            $table->string('status', 32)->default('active')->comment('active/disabled');
            $table->boolean('is_system')->default(false)->comment('Reserved for built-in roles');
            $table->text('description')->nullable()->comment('Draft role description');
            $table->timestamps();

            $table->unique('role_code', 'uk_merchant_roles_code');
            $table->index('role_scope', 'idx_merchant_roles_scope');
            $table->index('status', 'idx_merchant_roles_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_roles');
    }
};
