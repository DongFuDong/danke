<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdraw_requests', function (Blueprint $table): void {
            $table->string('channel_account_id', 64)->nullable()->after('wallet_type')->comment('huifu_accounts.account_no or future channel account id');
            $table->unsignedBigInteger('current_payout_record_id')->nullable()->after('release_transaction_id')->comment('withdraw_payout_records.id');
            $table->index('channel_account_id', 'idx_withdraw_requests_channel_account');
            $table->index('current_payout_record_id', 'idx_withdraw_requests_current_payout');
        });

        Schema::table('withdraw_payout_records', function (Blueprint $table): void {
            $table->unsignedBigInteger('huifu_account_id')->nullable()->after('channel_type')->comment('huifu_accounts.id');
            $table->string('channel_resp_code', 64)->nullable()->after('channel_payload')->comment('Latest channel response code');
            $table->string('channel_resp_desc', 255)->nullable()->after('channel_resp_code')->comment('Latest channel response description');
            $table->unsignedInteger('query_retry_count')->default(0)->after('channel_resp_desc')->comment('Channel query retry count');
            $table->index('huifu_account_id', 'idx_withdraw_payout_records_huifu_account');
        });
    }

    public function down(): void
    {
        Schema::table('withdraw_payout_records', function (Blueprint $table): void {
            $table->dropIndex('idx_withdraw_payout_records_huifu_account');
            $table->dropColumn([
                'huifu_account_id',
                'channel_resp_code',
                'channel_resp_desc',
                'query_retry_count',
            ]);
        });

        Schema::table('withdraw_requests', function (Blueprint $table): void {
            $table->dropIndex('idx_withdraw_requests_channel_account');
            $table->dropIndex('idx_withdraw_requests_current_payout');
            $table->dropColumn([
                'channel_account_id',
                'current_payout_record_id',
            ]);
        });
    }
};
