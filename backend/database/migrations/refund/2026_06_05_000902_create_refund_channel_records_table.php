<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_channel_records', function (Blueprint $table): void {
            $table->id();
            $table->string('channel_record_no', 64)->unique();
            $table->string('refund_no', 64)->index();
            $table->string('channel_type', 32)->index();
            $table->string('status', 32)->index();
            $table->decimal('requested_amount', 12, 2)->default(0);
            $table->decimal('confirmed_amount', 12, 2)->default(0);
            $table->string('channel_refund_no', 64)->nullable()->index();
            $table->string('payment_refund_no', 64)->nullable()->index();
            $table->string('payment_order_no', 64)->nullable()->index();
            $table->string('idempotency_key', 128)->nullable()->index();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_channel_records');
    }
};
