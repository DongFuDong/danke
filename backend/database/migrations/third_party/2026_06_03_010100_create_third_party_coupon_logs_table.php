<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('third_party_coupon_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('log_no', 64)->unique()->comment('Third-party coupon log number.');
            $table->string('channel_type', 32)->comment('meituan_coupon, douyin_coupon and so on.');
            $table->string('action_type', 16)->comment('VERIFY, CONSUME, QUERY');
            $table->string('request_no', 64)->comment('Caller request number for idempotency trace.');
            $table->string('voucher_code', 128)->comment('Third-party original voucher code.');
            $table->string('verify_id', 128)->nullable()->comment('Third-party verify id returned by channel.');
            $table->unsignedBigInteger('user_id')->comment('Business user id.');
            $table->unsignedBigInteger('store_id')->comment('Business store id.');
            $table->boolean('successful')->default(false)->comment('Whether the channel action succeeded.');
            $table->string('status', 32)->comment('Unified result status.');
            $table->string('message', 255)->nullable()->comment('Unified result message.');
            $table->json('raw_request')->nullable()->comment('Original request payload snapshot.');
            $table->json('raw_response')->nullable()->comment('Raw channel response payload, must be kept for audit.');
            $table->timestamp('occurred_at')->nullable()->comment('Channel action business time.');
            $table->timestamps();

            $table->index(['channel_type', 'voucher_code'], 'idx_tp_coupon_logs_channel_voucher');
            $table->index(['channel_type', 'verify_id'], 'idx_tp_coupon_logs_channel_verify');
            $table->index(['action_type', 'successful'], 'idx_tp_coupon_logs_action_success');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('third_party_coupon_logs');
    }
};
