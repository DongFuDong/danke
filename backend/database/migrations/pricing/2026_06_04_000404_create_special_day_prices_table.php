<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('special_day_prices', function (Blueprint $table): void {
            // PricingCenter draft:
            // - member-day style overrides become explicit calendar/weekday rules with versioned windows
            $table->id();
            $table->unsignedBigInteger('legacy_member_day_id')->nullable();
            $table->string('scope_type', 32)->default('store')->comment('store/category/room');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('business_type', 32)->default('general');
            $table->string('rule_type', 32)->comment('weekday/month_day/calendar_date');
            $table->string('rule_value', 64);
            $table->unsignedInteger('override_base_duration_minutes')->nullable();
            $table->decimal('override_base_price', 10, 2)->nullable();
            $table->decimal('override_over_price', 10, 2)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->boolean('enabled')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope_type', 'store_id', 'category_id', 'room_id'], 'idx_special_day_prices_scope');
            $table->index(['rule_type', 'rule_value'], 'idx_special_day_prices_rule_key');
            $table->index('legacy_member_day_id', 'idx_special_day_prices_legacy_member_day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_day_prices');
    }
};
