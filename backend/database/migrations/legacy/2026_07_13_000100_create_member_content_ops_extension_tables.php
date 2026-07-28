<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_addresses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('receiver_name', 128)->nullable();
            $table->string('receiver_mobile', 32)->nullable();
            $table->string('province', 64)->nullable();
            $table->string('city', 64)->nullable();
            $table->string('district', 64)->nullable();
            $table->string('address_line', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('legacy_address_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_address_id', 'uk_member_addresses_legacy');
            $table->index(['user_id', 'is_default'], 'idx_member_addresses_user_default');
        });

        Schema::create('member_login_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('login_channel', 32)->default('miniapp');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->string('legacy_session_key', 255)->nullable();
            $table->unsignedBigInteger('legacy_member_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_member_id', 'uk_member_login_logs_legacy_member');
            $table->index(['user_id', 'last_login_at'], 'idx_member_login_logs_user_time');
        });

        Schema::create('member_activity_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('franchisee_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('activity_type', 64);
            $table->string('direction', 16)->default('credit');
            $table->decimal('amount', 12, 4)->default(0);
            $table->string('source_table', 64);
            $table->string('source_pk', 64);
            $table->string('order_no', 64)->nullable();
            $table->string('remark', 255)->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['source_table', 'source_pk'], 'uk_member_activity_records_source');
            $table->index(['user_id', 'occurred_at'], 'idx_member_activity_records_user_time');
            $table->index(['store_id', 'occurred_at'], 'idx_member_activity_records_store_time');
        });

        Schema::create('user_commission_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('transaction_no', 64);
            $table->string('direction', 16)->default('credit');
            $table->string('transaction_type', 64)->default('commission');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status', 32)->default('posted');
            $table->string('order_no', 64)->nullable();
            $table->unsignedBigInteger('legacy_commission_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('transaction_no', 'uk_user_commission_transactions_no');
            $table->unique('legacy_commission_id', 'uk_user_commission_transactions_legacy');
            $table->index(['user_id', 'occurred_at'], 'idx_user_commission_transactions_user_time');
        });

        Schema::create('user_withdraw_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('request_no', 64);
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('fee_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->string('withdraw_channel', 32)->default('wechat');
            $table->string('status', 32)->default('pending_review');
            $table->string('recipient_name', 128)->nullable();
            $table->string('recipient_account', 255)->nullable();
            $table->string('payment_no', 128)->nullable();
            $table->string('reject_reason', 255)->nullable();
            $table->unsignedBigInteger('legacy_withdraw_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique('request_no', 'uk_user_withdraw_requests_no');
            $table->unique('legacy_withdraw_id', 'uk_user_withdraw_requests_legacy');
            $table->index(['user_id', 'status'], 'idx_user_withdraw_requests_user_status');
        });

        Schema::create('feedback_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('contact_name', 128)->nullable();
            $table->string('contact_mobile', 32)->nullable();
            $table->text('content')->nullable();
            $table->string('status', 32)->default('open');
            $table->unsignedBigInteger('legacy_feedback_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique('legacy_feedback_id', 'uk_feedback_records_legacy');
        });

        Schema::create('message_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('template_code', 64);
            $table->string('template_name', 128);
            $table->string('channel', 32)->default('system_message');
            $table->string('status', 32)->default('active');
            $table->string('title', 255)->nullable();
            $table->text('content')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('template_code', 'uk_message_templates_code');
        });

        Schema::create('notification_records', function (Blueprint $table): void {
            $table->id();
            $table->string('notice_no', 64);
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('channel', 32)->default('system_message');
            $table->string('receiver_type', 32)->default('user');
            $table->unsignedBigInteger('receiver_id')->nullable();
            $table->string('title', 255)->nullable();
            $table->text('content')->nullable();
            $table->string('status', 32)->default('delivered');
            $table->string('source_table', 64)->nullable();
            $table->string('source_pk', 64)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique('notice_no', 'uk_notification_records_no');
            $table->index(['receiver_type', 'receiver_id', 'status'], 'idx_notification_records_receiver');
        });

        Schema::create('sms_delivery_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('mobile', 32)->nullable();
            $table->text('content')->nullable();
            $table->unsignedBigInteger('legacy_sms_log_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique('legacy_sms_log_id', 'uk_sms_delivery_logs_legacy');
        });

        Schema::create('sms_code_records', function (Blueprint $table): void {
            $table->id();
            $table->string('mobile', 32)->nullable();
            $table->string('code', 16)->nullable();
            $table->unsignedInteger('valid_minutes')->default(5);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('resend_at')->nullable();
            $table->unsignedBigInteger('legacy_sms_validate_id')->nullable();
            $table->timestamps();

            $table->unique('legacy_sms_validate_id', 'uk_sms_code_records_legacy');
            $table->index(['mobile', 'issued_at'], 'idx_sms_code_records_mobile_time');
        });

        Schema::create('cleaning_tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('task_no', 64);
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('assigned_merchant_user_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('task_type', 32)->default('room_turnover');
            $table->string('source_table', 64)->nullable();
            $table->string('source_pk', 64)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique('task_no', 'uk_cleaning_tasks_no');
            $table->index(['store_id', 'status'], 'idx_cleaning_tasks_store_status');
        });

        Schema::create('cleaning_task_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cleaning_task_id');
            $table->string('action_code', 64);
            $table->string('operator_type', 32)->default('system');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('remark', 255)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['cleaning_task_id', 'occurred_at'], 'idx_cleaning_task_logs_task_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_task_logs');
        Schema::dropIfExists('cleaning_tasks');
        Schema::dropIfExists('sms_code_records');
        Schema::dropIfExists('sms_delivery_logs');
        Schema::dropIfExists('notification_records');
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('feedback_records');
        Schema::dropIfExists('user_withdraw_requests');
        Schema::dropIfExists('user_commission_transactions');
        Schema::dropIfExists('member_activity_records');
        Schema::dropIfExists('member_login_logs');
        Schema::dropIfExists('member_addresses');
    }
};
