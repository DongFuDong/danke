<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_wallets', function (Blueprint $table): void {
            // Legacy mapping draft:
            // - hy_com.balance / hy_com.agent_balance -> opening balance snapshot only
            // - this wallet is distinct from member wallet accounts and wallet_transactions
            $table->id();
            $table->unsignedBigInteger('franchisee_id')->comment('franchisees.id');
            $table->string('wallet_type', 32)->default('settlement')->comment('settlement/agent/reserve');
            $table->decimal('opening_balance', 12, 2)->default(0)->comment('Migration opening balance');
            $table->decimal('available_balance', 12, 2)->default(0)->comment('Available settlement balance');
            $table->decimal('frozen_balance', 12, 2)->default(0)->comment('Frozen settlement balance');
            $table->decimal('total_posted_amount', 12, 2)->default(0)->comment('Total posted amount');
            $table->decimal('total_withdrawn_amount', 12, 2)->default(0)->comment('Total withdrawn amount');
            $table->string('status', 32)->default('active')->comment('active/disabled/closed');
            $table->unsignedBigInteger('legacy_com_id')->nullable()->comment('Legacy trace: hy_com.id');
            $table->timestamps();

            $table->unique(['franchisee_id', 'wallet_type'], 'uk_franchisee_wallets_owner_type');
            $table->index('franchisee_id', 'idx_franchisee_wallets_franchisee');
            $table->index('wallet_type', 'idx_franchisee_wallets_type');
            $table->index('status', 'idx_franchisee_wallets_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_wallets');
    }
};
