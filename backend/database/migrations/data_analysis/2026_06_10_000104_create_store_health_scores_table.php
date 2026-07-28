<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_health_scores', function (Blueprint $table): void {
            $table->id();
            $table->date('stat_date');
            $table->unsignedBigInteger('store_id');
            $table->decimal('total_score', 6, 2)->default(0);
            $table->decimal('revenue_score', 6, 2)->default(0);
            $table->decimal('refund_score', 6, 2)->default(0);
            $table->decimal('device_score', 6, 2)->default(0);
            $table->decimal('cleaning_score', 6, 2)->default(0);
            $table->decimal('utilization_score', 6, 2)->default(0);
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique(['stat_date', 'store_id'], 'uk_store_health_scores_date_store');
            $table->index(['store_id', 'stat_date'], 'idx_store_health_scores_store_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_health_scores');
    }
};
