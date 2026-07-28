<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('franchisee_id');
            $table->decimal('principal_balance', 12, 2)->default(0);
            $table->decimal('gift_balance', 12, 2)->default(0);
            $table->decimal('total_balance', 12, 2)->default(0)->comment('principal_balance + gift_balance');
            $table->decimal('frozen_principal_balance', 12, 2)->default(0);
            $table->decimal('frozen_gift_balance', 12, 2)->default(0);
            $table->decimal('total_recharged_amount', 12, 2)->default(0);
            $table->decimal('total_gift_amount', 12, 2)->default(0);
            $table->decimal('total_consumed_amount', 12, 2)->default(0);
            $table->decimal('total_refunded_amount', 12, 2)->default(0);
            $table->unsignedInteger('recharge_count')->default(0);
            $table->string('status', 32)->default('active');
            $table->unsignedBigInteger('legacy_balance_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'franchisee_id'], 'uk_wallet_accounts_user_franchisee');
            $table->unique('legacy_balance_id', 'uk_wallet_accounts_legacy_balance');
            $table->index('franchisee_id', 'idx_wallet_accounts_franchisee');
            $table->index('status', 'idx_wallet_accounts_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_accounts');
    }
};
