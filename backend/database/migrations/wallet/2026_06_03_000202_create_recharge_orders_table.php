<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recharge_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('recharge_order_no', 64);
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('franchisee_id');
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('recharge_plan_id')->nullable();
            $table->decimal('pay_amount', 12, 2);
            $table->decimal('gift_amount', 12, 2)->default(0);
            $table->decimal('credited_total_amount', 12, 2)->default(0)->comment('pay_amount + gift_amount');
            $table->decimal('payable_amount', 12, 2);
            $table->string('status', 32)->default('wait_pay');
            $table->string('payment_order_no', 64)->nullable();
            $table->string('payment_transaction_no', 64)->nullable();
            $table->string('out_trade_no', 64)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->unsignedBigInteger('wallet_transaction_id')->nullable();
            $table->boolean('first_recharge_applied')->default(false);
            $table->unsignedBigInteger('legacy_order_recharge_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('recharge_order_no', 'uk_recharge_orders_no');
            $table->unique('payment_order_no', 'uk_recharge_orders_payment_order_no');
            $table->unique('payment_transaction_no', 'uk_recharge_orders_payment_txn_no');
            $table->index(['user_id', 'created_at'], 'idx_recharge_orders_user_time');
            $table->index(['franchisee_id', 'status'], 'idx_recharge_orders_franchisee_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recharge_orders');
    }
};
