<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_transaction_no', 64);
            $table->string('payment_order_no', 64);
            $table->string('business_type', 32)->nullable();
            $table->string('business_no', 64)->nullable();
            $table->string('order_no', 64)->nullable();
            $table->string('renewal_no', 64)->nullable();
            $table->string('transaction_no', 64)->nullable();
            $table->string('out_trade_no', 64)->nullable();
            $table->string('channel_code', 32);
            $table->string('channel_trade_no', 64)->nullable();
            $table->string('status', 32)->default('PENDING');
            $table->string('currency', 8)->default('CNY');
            $table->decimal('requested_amount', 12, 2)->default(0);
            $table->decimal('confirmed_amount', 12, 2)->default(0);
            $table->decimal('summary_amount', 12, 2)->default(0);
            $table->string('pay_scene', 32)->nullable();
            $table->string('payer_id', 64)->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->json('raw_request')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->unique('payment_transaction_no', 'uk_payment_transactions_no');
            $table->unique('payment_order_no', 'uk_payment_transactions_payment_order_no');
            $table->unique('transaction_no', 'uk_payment_transactions_transaction_no');
            $table->index(['business_type', 'business_no'], 'idx_payment_transactions_business');
            $table->index(['order_no', 'status'], 'idx_payment_transactions_order_status');
            $table->index(['renewal_no', 'status'], 'idx_payment_transactions_renewal_status');
            $table->index(['channel_code', 'status'], 'idx_payment_transactions_channel_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
