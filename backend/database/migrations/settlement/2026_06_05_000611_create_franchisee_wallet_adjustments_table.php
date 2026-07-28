<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_wallet_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->string('adjustment_no', 64)->comment('Readable adjustment request number');
            $table->unsignedBigInteger('franchisee_id')->comment('franchisees.id');
            $table->string('wallet_type', 32)->default('settlement')->comment('settlement/agent');
            $table->string('adjustment_type', 16)->comment('credit/debit');
            $table->decimal('amount', 12, 2)->default(0)->comment('Requested adjustment amount');
            $table->string('status', 32)->default('pending_approval')->comment('pending_approval/approved/rejected/cancelled');
            $table->unsignedBigInteger('applicant_id')->nullable()->comment('Merchant/admin applicant id');
            $table->unsignedBigInteger('reviewer_id')->nullable()->comment('Approval reviewer id');
            $table->string('source_module', 32)->nullable()->comment('Requested from which module');
            $table->string('source_type', 64)->nullable()->comment('Requested from which action');
            $table->string('source_id', 128)->nullable()->comment('External source identifier');
            $table->unsignedBigInteger('approved_transaction_id')->nullable()->comment('franchisee_wallet_transactions.id after approval');
            $table->string('idempotency_key', 128)->nullable()->comment('Approval idempotency key');
            $table->text('reason')->nullable()->comment('Business reason');
            $table->text('review_remark')->nullable()->comment('Approval remark');
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->unique('adjustment_no', 'uk_franchisee_wallet_adjustments_no');
            $table->unique('idempotency_key', 'uk_franchisee_wallet_adjustments_idempotency');
            $table->index(['franchisee_id', 'wallet_type'], 'idx_franchisee_wallet_adjustments_owner');
            $table->index('status', 'idx_franchisee_wallet_adjustments_status');
            $table->index(['source_module', 'source_type'], 'idx_franchisee_wallet_adjustments_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_wallet_adjustments');
    }
};
