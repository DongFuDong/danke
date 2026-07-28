<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_time_ranges', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('billing_rule_id');
            $table->unsignedTinyInteger('weekday')->nullable()->comment('1-7, ISO-8601 weekday; null means every day');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('price_type', 32)->default('minute')->comment('minute / package_block');
            $table->decimal('hourly_price', 10, 2)->default(0);
            $table->decimal('price_per_second_cent', 12, 4)->default(0);
            $table->decimal('package_price', 10, 2)->nullable();
            $table->unsignedInteger('package_minutes')->nullable();
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->decimal('minimum_charge_amount', 10, 2)->default(0);
            $table->unsignedInteger('minimum_charge_duration_seconds')->default(0);
            $table->json('waiver_duration_minutes')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('enabled_flag')->default(true);
            $table->unsignedBigInteger('legacy_wash_price_id')->nullable();
            $table->json('meta')->nullable()->comment('Legacy trace, package block payload, and reserved diagnostics');
            $table->timestamps();

            $table->index(['billing_rule_id', 'enabled_flag'], 'idx_price_time_ranges_rule_enabled');
            $table->index(['billing_rule_id', 'weekday', 'sort_order'], 'idx_price_time_ranges_rule_weekday_sort');
            $table->index(['price_type', 'enabled_flag'], 'idx_price_time_ranges_price_type_enabled');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_time_ranges');
    }
};
