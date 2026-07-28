<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('points_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_no', 64);
            $table->unsignedBigInteger('points_account_id');
            $table->unsignedBigInteger('user_id');
            $table->string('scope_type', 32)->default('platform');
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->string('direction', 16);
            $table->string('transaction_type', 64);
            $table->unsignedBigInteger('points');
            $table->unsignedBigInteger('before_points');
            $table->unsignedBigInteger('after_points');
            $table->bigInteger('frozen_points_delta')->default(0);
            $table->string('source_module', 32);
            $table->string('source_type', 64);
            $table->string('source_id', 64);
            $table->string('source_no', 64)->nullable();
            $table->string('idempotency_key', 128);
            $table->dateTime('expire_at')->nullable();
            $table->unsignedBigInteger('related_transaction_id')->nullable();
            $table->string('operator_type', 32)->default('system');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('remark', 500)->default('');
            $table->dateTime('occurred_at');
            $table->timestamp('created_at');

            $table->unique('transaction_no', 'uk_points_transactions_no');
            $table->unique('idempotency_key', 'uk_points_transactions_idempotency');
            $table->index(['points_account_id', 'occurred_at'], 'idx_points_transactions_account_time');
            $table->index(['user_id', 'occurred_at'], 'idx_points_transactions_user_time');
            $table->index(['source_module', 'source_type', 'source_id'], 'idx_points_transactions_source');
            $table->index('expire_at', 'idx_points_transactions_expire_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points_transactions');
    }
};
