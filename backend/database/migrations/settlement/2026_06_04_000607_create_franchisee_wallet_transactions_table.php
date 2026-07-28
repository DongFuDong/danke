<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_wallet_transactions', function (Blueprint $table): void {
            // This table must remain separate from member wallet_transactions.
            $table->id();
            $table->string('transaction_no', 64)->comment('Readable wallet transaction number');
            $table->unsignedBigInteger('wallet_id')->comment('franchisee_wallets.id');
            $table->unsignedBigInteger('franchisee_id')->comment('franchisees.id');
            $table->string('wallet_type', 32)->comment('settlement/agent/reserve');
            $table->string('transaction_type', 32)->comment('credit/debit/freeze/release/payout');
            $table->decimal('amount', 12, 2)->default(0)->comment('Transaction amount');
            $table->decimal('before_available_balance', 12, 2)->default(0)->comment('Before available balance');
            $table->decimal('after_available_balance', 12, 2)->default(0)->comment('After available balance');
            $table->decimal('before_frozen_balance', 12, 2)->default(0)->comment('Before frozen balance');
            $table->decimal('after_frozen_balance', 12, 2)->default(0)->comment('After frozen balance');
            $table->string('source_module', 32)->nullable()->comment('Source module');
            $table->string('source_type', 64)->nullable()->comment('Source type');
            $table->string('source_id', 128)->nullable()->comment('Source identifier');
            $table->string('idempotency_key', 128)->nullable()->comment('Posting idempotency key');
            $table->unsignedBigInteger('related_transaction_id')->nullable()->comment('Reverse/release link');
            $table->text('remark')->nullable()->comment('Remark');
            $table->timestamp('occurred_at')->useCurrent()->comment('Business occurred time');
            $table->timestamps();

            $table->unique('transaction_no', 'uk_franchisee_wallet_transactions_no');
            $table->unique('idempotency_key', 'uk_franchisee_wallet_transactions_idempotency');
            $table->index('wallet_id', 'idx_franchisee_wallet_transactions_wallet');
            $table->index('franchisee_id', 'idx_franchisee_wallet_transactions_franchisee');
            $table->index('wallet_type', 'idx_franchisee_wallet_transactions_type');
            $table->index('transaction_type', 'idx_franchisee_wallet_transactions_tx_type');
            $table->index('source_module', 'idx_franchisee_wallet_transactions_source_module');
            $table->index('source_type', 'idx_franchisee_wallet_transactions_source_type');
            $table->index('source_id', 'idx_franchisee_wallet_transactions_source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_wallet_transactions');
    }
};
