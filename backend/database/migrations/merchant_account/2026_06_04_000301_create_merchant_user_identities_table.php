<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_user_identities', function (Blueprint $table): void {
            // Legacy hy_staff mapping:
            // - hy_staff.account -> identity(account)
            // - hy_staff.mobile / hy_staff.phone -> identity(mobile)
            // - hy_staff.password -> credential_hash for account identity
            // - hy_staff.openid / hy_staff.unionid -> identity(openid|unionid)
            // - hy_staff.session_key -> legacy_session_key metadata snapshot
            // This draft keeps bind/unbind timestamps so openid can be rebound later without changing the table shape.
            $table->id();
            $table->unsignedBigInteger('merchant_user_id')->comment('Merchant account owner');
            $table->string('identity_type', 32)->comment('account/mobile/openid/unionid');
            $table->string('identifier', 191)->comment('Normalized identity value');
            $table->string('credential_hash', 255)->nullable()->comment('Reserved for account/password compatibility and future password upgrade');
            $table->string('identity_status', 32)->default('active')->comment('active/unbound/disabled');
            $table->boolean('is_primary')->default(false)->comment('Primary identity marker for login resolution');
            $table->string('legacy_session_key', 255)->nullable()->comment('Legacy mapping: hy_staff.session_key');
            $table->string('legacy_account_type', 64)->nullable()->comment('Legacy snapshot: hy_staff.account_type');
            $table->timestamp('bound_at')->nullable()->comment('Reserved for openid bind history');
            $table->timestamp('unbound_at')->nullable()->comment('Reserved for openid unbind history');
            $table->timestamps();

            $table->index('merchant_user_id', 'idx_merchant_user_identities_user');
            $table->index(['identity_type', 'identifier'], 'idx_merchant_user_identities_lookup');
            $table->index('identity_status', 'idx_merchant_user_identities_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_user_identities');
    }
};
