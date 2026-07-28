<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benefit_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('benefit_order_no', 64)->unique()->comment('Benefit order number.');
            $table->unsignedBigInteger('user_id')->comment('Buyer or receiver user id.');
            $table->unsignedBigInteger('template_id')->nullable()->comment('Source template id.');
            $table->string('benefit_type', 32)->comment('member_card, time_card, coupon, third_party_coupon');
            $table->string('status', 32)->default('draft')->comment('Benefit order lifecycle status.');
            $table->string('source_type', 32)->nullable()->comment('purchase, free_claim, merchant_grant, third_party_verify placeholder.');
            $table->string('source_id', 64)->nullable()->comment('Upstream source business id placeholder.');
            $table->string('source_no', 64)->nullable()->comment('Upstream source business number placeholder.');
            $table->string('source_channel', 32)->nullable()->comment('cashier, app, third_party and so on.');
            $table->string('grant_status', 32)->default('pending')->comment('pending, success, failed placeholder.');
            $table->string('payment_order_no', 64)->nullable()->comment('Payment module order number.');
            $table->string('payment_transaction_no', 64)->nullable()->comment('Payment transaction number.');
            $table->string('out_trade_no', 64)->nullable()->comment('External payment trade number.');
            $table->string('third_channel_type', 32)->nullable()->comment('Third-party coupon provider channel type.');
            $table->string('third_voucher_code', 128)->nullable()->comment('Third-party voucher or coupon code.');
            $table->string('third_verify_id', 128)->nullable()->comment('Third-party verification id.');
            $table->unsignedBigInteger('granted_benefit_id')->nullable()->comment('Granted owned benefit id after success.');
            $table->unsignedBigInteger('franchisee_id')->default(0)->comment('Future franchisee scope placeholder.');
            $table->unsignedBigInteger('store_id')->nullable()->comment('Future store scope placeholder.');
            $table->string('operator_type', 32)->nullable()->comment('user, merchant, admin, system placeholder.');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('Future operator id placeholder.');
            $table->string('idempotency_key', 128)->nullable()->comment('Future cross-source idempotency key placeholder.');
            $table->timestamp('paid_at')->nullable()->comment('Payment success time.');
            $table->json('metadata')->nullable()->comment('Order extension payload.');
            $table->timestamps();

            $table->index(['user_id', 'status'], 'idx_benefit_orders_user_status');
            $table->index(['template_id', 'benefit_type'], 'idx_benefit_orders_template_type');
            $table->index(['source_type', 'source_id'], 'idx_benefit_orders_source');
            $table->index(['payment_order_no', 'payment_transaction_no'], 'idx_benefit_orders_payment_refs');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benefit_orders');
    }
};
