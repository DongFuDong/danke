<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdraw_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('withdraw_request_id')->nullable()->comment('withdraw_requests.id');
            $table->string('request_no', 64)->comment('Withdraw request no snapshot');
            $table->string('from_status', 32)->nullable()->comment('Previous withdraw status');
            $table->string('to_status', 32)->comment('Current withdraw status');
            $table->string('action', 64)->comment('requested/approved/rejected/payout_submitted/payout_succeeded/payout_failed/retry');
            $table->text('remark')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index('withdraw_request_id', 'idx_withdraw_status_logs_request');
            $table->index('request_no', 'idx_withdraw_status_logs_request_no');
            $table->index('to_status', 'idx_withdraw_status_logs_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdraw_status_logs');
    }
};
