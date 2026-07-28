<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_report_snapshot_items', function (Blueprint $table): void {
            $table->id();
            $table->string('snapshot_no', 64);
            $table->string('metric_code', 64);
            $table->string('metric_group', 64);
            $table->string('metric_value', 64);
            $table->string('metric_unit', 32)->default('amount');
            $table->string('metric_label', 128)->nullable();
            $table->timestamps();

            $table->index('snapshot_no', 'idx_financial_report_snapshot_items_snapshot');
            $table->index('metric_code', 'idx_financial_report_snapshot_items_metric');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_report_snapshot_items');
    }
};
