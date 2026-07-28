<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_ledger_entries', function (Blueprint $table): void {
            // Projection table only. This is not the wallet balance truth source.
            $table->id();
            $table->string('ledger_entry_no', 64)->comment('Readable unified ledger projection number');
            $table->string('projection_key', 128)->comment('Unique source projection key');
            $table->string('ledger_side', 32)->comment('member_wallet/settlement_wallet');
            $table->string('wallet_type', 32)->comment('member/settlement/agent');
            $table->string('business_type', 64)->comment('Projected business type');
            $table->string('direction', 16)->comment('credit/debit');
            $table->unsignedBigInteger('user_id')->nullable()->comment('Member wallet owner, nullable for settlement side');
            $table->unsignedBigInteger('franchisee_id')->nullable()->comment('Franchisee owner');
            $table->unsignedBigInteger('wallet_account_id')->nullable()->comment('wallet_accounts.id or franchisee_wallets.id');
            $table->decimal('amount', 12, 2)->default(0)->comment('Canonical projected amount');
            $table->decimal('principal_amount', 12, 2)->default(0)->comment('Member principal component only');
            $table->decimal('gift_amount', 12, 2)->default(0)->comment('Member gift component only');
            $table->string('source_module', 32)->comment('Source module');
            $table->string('source_type', 64)->comment('Source type');
            $table->string('source_id', 128)->comment('Source identifier');
            $table->string('truth_table', 64)->comment('wallet_transactions/franchisee_wallet_transactions/...'); 
            $table->json('caliber_keys')->nullable()->comment('wallet_balance/operating_flow/financial_arrival tags');
            $table->boolean('is_projection_only')->default(true)->comment('Always true for C44 projection table');
            $table->string('projector_version', 32)->default('c44_v1');
            $table->text('remark')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->unique('ledger_entry_no', 'uk_account_ledger_entries_no');
            $table->unique('projection_key', 'uk_account_ledger_entries_projection');
            $table->index(['ledger_side', 'occurred_at'], 'idx_account_ledger_entries_side_time');
            $table->index(['franchisee_id', 'occurred_at'], 'idx_account_ledger_entries_franchisee_time');
            $table->index(['user_id', 'occurred_at'], 'idx_account_ledger_entries_user_time');
            $table->index(['truth_table', 'occurred_at'], 'idx_account_ledger_entries_truth_time');
            $table->index(['source_module', 'source_type', 'source_id'], 'idx_account_ledger_entries_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_ledger_entries');
    }
};
