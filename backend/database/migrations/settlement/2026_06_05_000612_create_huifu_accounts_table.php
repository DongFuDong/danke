<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('huifu_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('franchisee_id')->comment('franchisees.id');
            $table->string('account_no', 64)->comment('Internal Huifu account number');
            $table->string('merchant_no', 64)->comment('Huifu merchant number');
            $table->string('channel_type', 32)->default('huifu');
            $table->string('subject_type', 32)->comment('merchant/person');
            $table->string('subject_name', 128)->comment('Subject display name');
            $table->string('status', 32)->default('pending_channel_activation')->comment('pending_channel_activation/active/reopening_required/disabled');
            $table->string('channel_status', 32)->nullable()->comment('Last synced channel account status');
            $table->decimal('last_channel_balance', 12, 2)->default(0)->comment('Last synced channel available balance');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique('account_no', 'uk_huifu_accounts_no');
            $table->unique('merchant_no', 'uk_huifu_accounts_merchant_no');
            $table->index(['franchisee_id', 'status'], 'idx_huifu_accounts_owner_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('huifu_accounts');
    }
};
