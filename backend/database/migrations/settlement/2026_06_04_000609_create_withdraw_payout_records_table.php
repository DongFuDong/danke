<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdraw_payout_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('withdraw_request_id')->comment('withdraw_requests.id');
            $table->string('request_no', 64)->comment('Withdraw request number snapshot');
            $table->string('payout_no', 64)->comment('Readable payout number');
            $table->string('status', 32)->default('pending')->comment('pending/processing/succeeded/failed');
            $table->string('channel_type', 32)->nullable()->comment('wechat/huifu/bank/manual');
            $table->string('external_trade_no', 128)->nullable()->comment('Channel trade number');
            $table->decimal('submitted_amount', 12, 2)->default(0)->comment('Submitted gross amount');
            $table->decimal('paid_amount', 12, 2)->default(0)->comment('Actual paid net amount');
            $table->unsignedBigInteger('wallet_transaction_id')->nullable()->comment('franchisee_wallet_transactions.id');
            $table->json('channel_payload')->nullable()->comment('Reserved request/response payload');
            $table->timestamp('processed_at')->nullable()->comment('Process time');
            $table->timestamps();

            $table->unique('payout_no', 'uk_withdraw_payout_records_no');
            $table->index('withdraw_request_id', 'idx_withdraw_payout_records_request');
            $table->index('request_no', 'idx_withdraw_payout_records_request_no');
            $table->index('status', 'idx_withdraw_payout_records_status');
            $table->index('external_trade_no', 'idx_withdraw_payout_records_external');
            $table->index('wallet_transaction_id', 'idx_withdraw_payout_records_wallet_tx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdraw_payout_records');
    }
};
