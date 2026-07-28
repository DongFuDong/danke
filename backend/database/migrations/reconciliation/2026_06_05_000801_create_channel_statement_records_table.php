<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_statement_records', function (Blueprint $table): void {
            $table->id();
            $table->string('record_no', 64);
            $table->string('batch_no', 64);
            $table->string('channel_type', 32);
            $table->string('statement_type', 32);
            $table->string('business_type', 32);
            $table->string('channel_trade_no', 128)->nullable();
            $table->string('payment_order_no', 128)->nullable();
            $table->string('refund_transaction_no', 128)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status', 32)->default('unknown');
            $table->json('raw_payload')->nullable();
            $table->json('normalized_payload')->nullable();
            $table->timestamps();

            $table->unique('record_no', 'uk_channel_statement_records_no');
            $table->index('batch_no', 'idx_channel_statement_records_batch');
            $table->index('channel_trade_no', 'idx_channel_statement_records_channel_trade');
            $table->index('payment_order_no', 'idx_channel_statement_records_payment_order');
            $table->index('refund_transaction_no', 'idx_channel_statement_records_refund_tx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_statement_records');
    }
};
