<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wechat_notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('scene_code', 64);
            $table->string('recipient_type', 32);
            $table->unsignedBigInteger('recipient_ref_id')->nullable();
            $table->unsignedBigInteger('member_id')->nullable();
            $table->unsignedBigInteger('merchant_user_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('recipient_openid', 191)->nullable();
            $table->string('recipient_unionid', 191)->nullable();
            $table->string('order_no', 64)->nullable();
            $table->string('reservation_no', 64)->nullable();
            $table->string('business_key', 128)->nullable();
            $table->string('template_id', 128)->nullable();
            $table->string('idempotency_key', 191);
            $table->string('status', 32)->default('pending');
            $table->string('skip_reason', 191)->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique('idempotency_key', 'uk_wechat_notification_logs_idempotency');
            $table->index(['scene_code', 'status'], 'idx_wechat_notification_logs_scene_status');
            $table->index('store_id', 'idx_wechat_notification_logs_store');
            $table->index('order_no', 'idx_wechat_notification_logs_order');
            $table->index('reservation_no', 'idx_wechat_notification_logs_reservation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wechat_notification_logs');
    }
};
