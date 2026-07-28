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
            $table->decimal('free_duration_deduct_amount', 12, 2)->default(0)->after('benefit_writeoff_amount');
            $table->decimal('coupon_deduct_amount', 12, 2)->default(0)->after('free_duration_deduct_amount');
            $table->decimal('gift_balance_paid_amount', 12, 2)->default(0)->after('coupon_deduct_amount');
            $table->decimal('principal_balance_paid_amount', 12, 2)->default(0)->after('gift_balance_paid_amount');
        });
    }

    public function down(): void
    {
        Schema::table('order_amount_snapshots', function (Blueprint $table): void {
            $table->dropColumn([
                'free_duration_deduct_amount',
                'coupon_deduct_amount',
                'gift_balance_paid_amount',
                'principal_balance_paid_amount',
            ]);
        });
    }
};
