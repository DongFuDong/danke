<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_login_logs', function (Blueprint $table): void {
            // Legacy hy_staff / old merchant login behavior mapping:
            // - old storeLogin/storeCleaningLogin account input -> account_input
            // - old hy_staff.id -> legacy_staff_id
            // - old hy_staff.com_id -> selected_franchisee_id
            // - old hy_staff.wx_last_store_id -> selected_store_id
            // - old hy_staff.openid -> wechat_openid
            $table->id();
            $table->unsignedBigInteger('merchant_user_id')->nullable()->comment('Resolved merchant account id after login');
            $table->unsignedBigInteger('legacy_staff_id')->nullable()->comment('Legacy mapping: hy_staff.id');
            $table->string('account_input', 128)->comment('Submitted account for old account/password compatibility');
            $table->string('login_channel', 32)->default('account_password')->comment('account_password/wechat_bind/other');
            $table->unsignedBigInteger('selected_franchisee_id')->nullable()->comment('Selected franchisee for multi-franchisee login');
            $table->unsignedBigInteger('selected_store_id')->nullable()->comment('Selected or resolved current store');
            $table->string('wechat_openid', 191)->nullable()->comment('Reserved for wechat bind/login correlation');
            $table->boolean('successful')->default(false)->comment('Login result flag');
            $table->string('failure_reason', 255)->nullable()->comment('Failure code or business reason');
            $table->string('request_ip', 45)->nullable()->comment('Request IP snapshot');
            $table->string('user_agent', 255)->nullable()->comment('Request user agent snapshot');
            $table->timestamp('occurred_at')->useCurrent()->comment('Login attempt time');
            $table->timestamps();

            $table->index('merchant_user_id', 'idx_merchant_login_logs_user');
            $table->index('legacy_staff_id', 'idx_merchant_login_logs_legacy_staff');
            $table->index('selected_franchisee_id', 'idx_merchant_login_logs_franchisee');
            $table->index('successful', 'idx_merchant_login_logs_successful');
            $table->index('occurred_at', 'idx_merchant_login_logs_occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_login_logs');
    }
};
