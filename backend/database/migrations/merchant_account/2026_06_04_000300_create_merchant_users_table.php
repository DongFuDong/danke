<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_users', function (Blueprint $table): void {
            // Legacy hy_staff mapping:
            // - hy_staff.id -> legacy_staff_id
            // - hy_staff.account_type -> account_type_hint
            // - hy_staff.com_id should move into future membership rows; default_franchisee_id is only a compatibility hint.
            // - hy_staff.wx_last_store_id -> default_store_id
            // - hy_staff.wx_last_login_time -> last_login_at
            $table->id();
            $table->unsignedBigInteger('legacy_staff_id')->nullable()->comment('Legacy mapping: hy_staff.id');
            $table->string('display_name', 128)->comment('Draft display name for merchant account');
            $table->string('status', 32)->default('draft')->comment('Draft merchant user lifecycle status');
            $table->unsignedBigInteger('default_franchisee_id')->nullable()->comment('Compatibility hint from hy_staff.com_id; true multi-franchisee selection belongs to membership layer');
            $table->unsignedBigInteger('default_store_id')->nullable()->comment('Compatibility hint from hy_staff.wx_last_store_id');
            $table->string('account_type_hint', 64)->nullable()->comment('Legacy mapping: hy_staff.account_type');
            $table->string('mobile', 32)->nullable()->comment('Draft denormalized mobile snapshot');
            $table->timestamp('last_login_at')->nullable()->comment('Legacy mapping: hy_staff.wx_last_login_time');
            $table->timestamp('password_upgraded_at')->nullable()->comment('Reserved for legacy account/password hash upgrade tracking');
            $table->timestamps();
            $table->softDeletes();

            $table->unique('legacy_staff_id', 'uk_merchant_users_legacy_staff');
            $table->index('status', 'idx_merchant_users_status');
            $table->index('default_franchisee_id', 'idx_merchant_users_default_franchisee');
            $table->index('default_store_id', 'idx_merchant_users_default_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_users');
    }
};
