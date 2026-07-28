<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_callback_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('callback_log_no', 64);
            $table->string('callback_identity', 191)->nullable();
            $table->string('idempotency_key', 191)->nullable();
            $table->string('payment_transaction_no', 64)->nullable();
            $table->string('payment_order_no', 64)->nullable();
            $table->string('business_type', 32)->nullable();
            $table->string('business_no', 64)->nullable();
            $table->string('order_no', 64)->nullable();
            $table->string('channel_code', 32);
            $table->string('callback_type', 32)->nullable();
            $table->string('status', 32)->default('RECEIVED');
            $table->boolean('signature_verified')->default(false);
            $table->json('payload');
            $table->json('meta')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique('callback_log_no', 'uk_payment_callback_logs_no');
            $table->index(['callback_identity', 'status'], 'idx_payment_callback_logs_identity');
            $table->index(['idempotency_key', 'status'], 'idx_payment_callback_logs_idempotency');
            $table->index(['payment_transaction_no', 'status'], 'idx_payment_callback_logs_transaction');
            $table->index(['payment_order_no', 'status'], 'idx_payment_callback_logs_order');
            $table->index(['business_type', 'business_no'], 'idx_payment_callback_logs_business');
            $table->index(['channel_code', 'received_at'], 'idx_payment_callback_logs_channel_received');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_callback_logs');
    }
};
