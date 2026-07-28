<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table): void {
            // Canonical member wallet ledger table for B38/B43. Do not re-introduce wallet_ledgers.
            $table->id();
            $table->string('transaction_no', 64);
            $table->unsignedBigInteger('wallet_account_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('franchisee_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('direction', 16)->comment('credit/debit');
            $table->string('transaction_type', 64)->comment('recharge/consume/refund/merchant_gift/merchant_debit');
            $table->decimal('principal_amount', 12, 2)->default(0);
            $table->decimal('gift_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('before_principal_balance', 12, 2);
            $table->decimal('before_gift_balance', 12, 2);
            $table->decimal('before_total_balance', 12, 2);
            $table->decimal('after_principal_balance', 12, 2);
            $table->decimal('after_gift_balance', 12, 2);
            $table->decimal('after_total_balance', 12, 2);
            $table->string('order_no', 64)->nullable();
            $table->string('renewal_no', 64)->nullable();
            $table->string('payment_transaction_no', 64)->nullable();
            $table->string('refund_transaction_no', 64)->nullable();
            $table->decimal('summary_amount', 12, 2)->default(0)->comment('canonical amount projection for reconciliation reuse');
            $table->string('source_module', 32);
            $table->string('source_type', 64);
            $table->string('source_id', 64);
            $table->string('idempotency_key', 128);
            $table->unsignedBigInteger('related_transaction_id')->nullable();
            $table->string('operator_type', 32)->default('system');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('remark', 500)->default('');
            $table->dateTime('occurred_at');
            $table->timestamp('created_at');

            $table->unique('transaction_no', 'uk_wallet_transactions_no');
            $table->unique('idempotency_key', 'uk_wallet_transactions_idempotency');
            $table->index(['wallet_account_id', 'occurred_at'], 'idx_wallet_transactions_account_time');
            $table->index(['user_id', 'occurred_at'], 'idx_wallet_transactions_user_time');
            $table->index(['source_module', 'source_type', 'source_id'], 'idx_wallet_transactions_source');
            $table->index(['franchisee_id', 'occurred_at'], 'idx_wallet_transactions_franchisee_time');
            $table->index(['order_no', 'occurred_at'], 'idx_wallet_transactions_order_time');
            $table->index(['payment_transaction_no'], 'idx_wallet_transactions_payment_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
