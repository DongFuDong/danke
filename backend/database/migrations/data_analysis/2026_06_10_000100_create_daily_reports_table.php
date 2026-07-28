<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table): void {
            $table->id();
            $table->date('stat_date');
            $table->string('scope_type', 32);
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->unsignedInteger('order_count')->default(0);
            $table->unsignedInteger('paid_order_count')->default(0);
            $table->unsignedInteger('refund_count')->default(0);
            $table->decimal('revenue_amount', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->decimal('net_revenue_amount', 12, 2)->default(0);
            $table->decimal('room_utilization_rate', 6, 4)->default(0);
            $table->decimal('device_online_rate', 6, 4)->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique(['scope_type', 'scope_id', 'stat_date'], 'uk_daily_reports_scope_date');
            $table->index(['stat_date', 'scope_type'], 'idx_daily_reports_date_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};
