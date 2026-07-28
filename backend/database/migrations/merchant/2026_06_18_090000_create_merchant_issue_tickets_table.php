<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_issue_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_no', 64);
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('merchant_user_id')->nullable();
            $table->unsignedBigInteger('assigned_cleaner_user_id')->nullable();
            $table->string('order_no', 64)->nullable();
            $table->string('anomaly_type', 64);
            $table->string('severity', 32)->default('medium');
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('open');
            $table->string('source', 64)->default('admin_collab');
            $table->text('latest_follow_up')->nullable();
            $table->text('resolution_summary')->nullable();
            $table->string('operator_type', 32)->default('admin');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('ticket_no', 'uk_merchant_issue_tickets_no');
            $table->index(['store_id', 'status'], 'idx_merchant_issue_tickets_store_status');
            $table->index(['room_id', 'status'], 'idx_merchant_issue_tickets_room_status');
            $table->index(['order_no', 'status'], 'idx_merchant_issue_tickets_order_status');
            $table->index(['anomaly_type', 'status'], 'idx_merchant_issue_tickets_type_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_issue_tickets');
    }
};
