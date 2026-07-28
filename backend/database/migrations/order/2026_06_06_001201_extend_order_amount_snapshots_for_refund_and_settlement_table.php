<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_amount_snapshots', function (Blueprint $table): void {
            $table->decimal('principal_balance_refunded_amount', 12, 2)->default(0)->after('principal_balance_paid_amount');
            $table->decimal('gift_balance_refunded_amount', 12, 2)->default(0)->after('principal_balance_refunded_amount');
            $table->decimal('settlement_base_amount', 12, 2)->default(0)->after('gift_balance_refunded_amount');
        });
    }

    public function down(): void
    {
        Schema::table('order_amount_snapshots', function (Blueprint $table): void {
            $table->dropColumn([
                'principal_balance_refunded_amount',
                'gift_balance_refunded_amount',
                'settlement_base_amount',
            ]);
        });
    }
};
