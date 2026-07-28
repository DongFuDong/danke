<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_report_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('snapshot_no', 64);
            $table->string('snapshot_type', 64)->comment('financial_dashboard/payment_funnel');
            $table->date('business_date')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('snapshot_no', 'uk_financial_report_snapshots_no');
            $table->index(['snapshot_type', 'business_date'], 'idx_financial_report_snapshots_type_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_report_snapshots');
    }
};
