<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdraw_operation_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('withdraw_request_id')->nullable()->comment('withdraw_requests.id');
            $table->string('request_no', 64)->comment('Request number snapshot');
            $table->string('action', 32)->comment('requested/approved/rejected/paid/released');
            $table->unsignedBigInteger('operator_user_id')->nullable()->comment('Operator id');
            $table->json('before_snapshot')->nullable()->comment('Before state');
            $table->json('after_snapshot')->nullable()->comment('After state');
            $table->text('remark')->nullable()->comment('Operation remark');
            $table->timestamp('occurred_at')->useCurrent()->comment('Operation time');
            $table->timestamps();

            $table->index('withdraw_request_id', 'idx_withdraw_operation_logs_request');
            $table->index('request_no', 'idx_withdraw_operation_logs_request_no');
            $table->index('action', 'idx_withdraw_operation_logs_action');
            $table->index('operator_user_id', 'idx_withdraw_operation_logs_operator');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdraw_operation_logs');
    }
};
