<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_order_no', 64);
            $table->string('business_type', 32)->nullable();
            $table->string('business_no', 64)->nullable();
            $table->string('order_no', 64)->nullable();
            $table->string('reservation_no', 64)->nullable();
            $table->string('channel_code', 32)->default('legacy');
            $table->string('status', 32)->default('paid');
            $table->decimal('requested_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('currency', 8)->default('CNY');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->json('meta')->nullable();

            $table->unique('payment_order_no', 'uk_payment_orders_no');
            $table->index(['order_no', 'status'], 'idx_payment_orders_order_status');
            $table->index(['reservation_no', 'status'], 'idx_payment_orders_reservation_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_orders');
    }
};
