<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdraw_requests', function (Blueprint $table): void {
            // Legacy hy_com_withdraw mapping:
            // - withdrawal must begin as a request row
            // - payout execution must be recorded separately
            // - direct wallet balance deduction is forbidden
            $table->id();
            $table->string('request_no', 64)->comment('Readable withdraw request number');
            $table->unsignedBigInteger('franchisee_id')->comment('franchisees.id');
            $table->unsignedBigInteger('wallet_id')->nullable()->comment('franchisee_wallets.id');
            $table->string('wallet_type', 32)->default('settlement')->comment('settlement/agent');
            $table->decimal('amount', 12, 2)->default(0)->comment('Requested amount');
            $table->decimal('fee_amount', 12, 2)->default(0)->comment('Withdrawal fee');
            $table->decimal('net_amount', 12, 2)->default(0)->comment('Net payout amount');
            $table->string('status', 32)->default('pending_review')->comment('pending_review/approved/rejected/paid/cancelled');
            $table->unsignedBigInteger('freeze_transaction_id')->nullable()->comment('franchisee_wallet_transactions.id');
            $table->unsignedBigInteger('release_transaction_id')->nullable()->comment('franchisee_wallet_transactions.id');
            $table->unsignedBigInteger('approved_by')->nullable()->comment('Approver id');
            $table->unsignedBigInteger('rejected_by')->nullable()->comment('Rejector id');
            $table->timestamp('requested_at')->nullable()->comment('Request time');
            $table->timestamp('approved_at')->nullable()->comment('Approval time');
            $table->timestamp('rejected_at')->nullable()->comment('Reject time');
            $table->string('idempotency_key', 128)->nullable()->comment('Request idempotency key');
            $table->text('remark')->nullable()->comment('Request remark');
            $table->timestamps();

            $table->unique('request_no', 'uk_withdraw_requests_no');
            $table->unique('idempotency_key', 'uk_withdraw_requests_idempotency');
            $table->index('franchisee_id', 'idx_withdraw_requests_franchisee');
            $table->index('wallet_id', 'idx_withdraw_requests_wallet');
            $table->index('status', 'idx_withdraw_requests_status');
            $table->index('freeze_transaction_id', 'idx_withdraw_requests_freeze_tx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdraw_requests');
    }
};
