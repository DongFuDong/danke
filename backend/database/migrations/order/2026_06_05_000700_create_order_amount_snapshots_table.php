<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_amount_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('snapshot_no', 64);
            $table->string('snapshot_type', 32)->comment('main_order/renewal_order/summary_amount');
            $table->string('order_no', 64);
            $table->string('parent_order_no', 64)->nullable();
            $table->string('renewal_no', 64)->nullable();
            $table->string('currency', 8)->default('CNY');
            $table->decimal('list_price_amount', 12, 2)->default(0);
            $table->decimal('original_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('coupon_amount', 12, 2)->default(0);
            $table->decimal('benefit_writeoff_amount', 12, 2)->default(0);
            $table->decimal('wallet_principal_amount', 12, 2)->default(0);
            $table->decimal('wallet_gift_amount', 12, 2)->default(0);
            $table->decimal('channel_paid_amount', 12, 2)->default(0);
            $table->decimal('payable_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->decimal('final_amount', 12, 2)->default(0);
            $table->decimal('summary_amount', 12, 2)->default(0)->comment('main + renewal unified projection');
            $table->string('source_module', 32)->default('order_center');
            $table->string('reconcile_status', 32)->default('pending');
            $table->json('meta')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->unique('snapshot_no', 'uk_order_amount_snapshots_no');
            $table->index(['order_no', 'snapshot_type'], 'idx_order_amount_snapshots_order_type');
            $table->index(['parent_order_no', 'snapshot_type'], 'idx_order_amount_snapshots_parent_type');
            $table->index(['renewal_no'], 'idx_order_amount_snapshots_renewal_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_amount_snapshots');
    }
};
