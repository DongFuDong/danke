<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('huifu_api_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('huifu_account_id')->nullable()->comment('huifu_accounts.id');
            $table->string('action', 64)->comment('open/modify/bind/query/payout/retry/reconcile');
            $table->string('request_no', 64)->nullable()->comment('Business request no');
            $table->string('resp_code', 64)->nullable()->comment('Channel response code');
            $table->string('resp_desc', 255)->nullable()->comment('Channel response description');
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index(['huifu_account_id', 'action'], 'idx_huifu_api_logs_owner_action');
            $table->index('request_no', 'idx_huifu_api_logs_request_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('huifu_api_logs');
    }
};
