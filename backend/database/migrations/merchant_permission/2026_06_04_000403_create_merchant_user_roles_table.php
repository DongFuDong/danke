<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_user_roles', function (Blueprint $table): void {
            // Draft user-role assignment:
            // - merchant_user_id links to MerchantAccount module
            // - membership_identifier is reserved until dedicated membership relation lands
            // - role assignment can differ by franchisee/store context
            $table->id();
            $table->unsignedBigInteger('merchant_user_id')->comment('merchant_users.id from MerchantAccount module');
            $table->unsignedBigInteger('role_id')->comment('merchant_roles.id');
            $table->string('membership_identifier', 128)->nullable()->comment('Reserved selector for one account choosing multiple franchisees');
            $table->unsignedBigInteger('franchisee_id')->nullable()->comment('Optional franchisee scope');
            $table->unsignedBigInteger('store_id')->nullable()->comment('Optional store scope');
            $table->string('status', 32)->default('active')->comment('active/disabled');
            $table->timestamps();

            $table->index('merchant_user_id', 'idx_merchant_user_roles_user');
            $table->index('role_id', 'idx_merchant_user_roles_role');
            $table->index('membership_identifier', 'idx_merchant_user_roles_membership');
            $table->index('franchisee_id', 'idx_merchant_user_roles_franchisee');
            $table->index('store_id', 'idx_merchant_user_roles_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_user_roles');
    }
};
