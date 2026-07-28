<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_sessions', function (Blueprint $table): void {
            // Legacy hy_staff mapping:
            // - hy_staff.session_key -> session_key
            // - hy_staff.openid -> wechat_openid
            // - hy_staff.wx_last_store_id -> current_store_id
            // - hy_staff.com_id should not stay on merchant_users; current_franchisee_id records the selected login context
            // - membership_identifier is reserved so one account can choose multiple franchisees before a dedicated membership table lands.
            $table->id();
            $table->unsignedBigInteger('merchant_user_id')->comment('Merchant account owner');
            $table->string('session_id', 128)->comment('Merchant session token id / jti');
            $table->string('membership_identifier', 128)->nullable()->comment('Reserved selector for multi-franchisee account options');
            $table->unsignedBigInteger('current_franchisee_id')->nullable()->comment('Selected franchisee context');
            $table->unsignedBigInteger('current_store_id')->nullable()->comment('Selected store context');
            $table->unsignedInteger('data_scope_version')->default(1)->comment('Permission/data-scope snapshot version');
            $table->string('wechat_openid', 191)->nullable()->comment('Reserved for bound wechat identity context');
            $table->string('session_key', 255)->nullable()->comment('Legacy mapping: hy_staff.session_key');
            $table->string('status', 32)->default('active')->comment('active/revoked/replaced/expired');
            $table->string('replaced_by_session_id', 128)->nullable()->comment('Reserved for single-login replacement chain');
            $table->timestamp('last_used_at')->nullable()->comment('Reserved for sliding expiration');
            $table->timestamp('expires_at')->nullable()->comment('Reserved for token/session expiry');
            $table->timestamp('revoked_at')->nullable()->comment('Revocation time');
            $table->timestamps();

            $table->unique('session_id', 'uk_merchant_sessions_session_id');
            $table->index('merchant_user_id', 'idx_merchant_sessions_user');
            $table->index('membership_identifier', 'idx_merchant_sessions_membership');
            $table->index('current_franchisee_id', 'idx_merchant_sessions_franchisee');
            $table->index('current_store_id', 'idx_merchant_sessions_store');
            $table->index('status', 'idx_merchant_sessions_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_sessions');
    }
};
