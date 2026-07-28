<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_rule_segments', function (Blueprint $table): void {
            // PricingCenter draft:
            // - old hy_wash_price rows map into rule segments here
            // - segment rows keep hourly price, deposit, minimum charge, and waiver duration compatibility
            $table->id();
            $table->unsignedBigInteger('price_rule_id');
            $table->unsignedBigInteger('legacy_wash_price_id')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('hourly_price', 10, 2)->default('0.00');
            $table->decimal('price_per_second_cent', 10, 4)->default('0.0000');
            $table->decimal('deposit_amount', 10, 2)->default('0.00');
            $table->decimal('minimum_charge_amount', 10, 2)->default('0.00');
            $table->unsignedInteger('minimum_charge_duration_seconds')->default(0);
            $table->json('waiver_duration_minutes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('price_rule_id', 'idx_price_rule_segments_rule');
            $table->index('legacy_wash_price_id', 'idx_price_rule_segments_legacy_wash_price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_rule_segments');
    }
};
