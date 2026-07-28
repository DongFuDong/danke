<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_prices', function (Blueprint $table): void {
            // PricingCenter draft:
            // - package prices stay queryable independently from room detail payload composition
            $table->id();
            $table->unsignedBigInteger('legacy_store_price_id')->nullable();
            $table->string('scope_type', 32)->default('store')->comment('store/category/room');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('business_type', 32)->default('general');
            $table->string('plan_name', 128);
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->decimal('sale_price', 10, 2)->default('0.00');
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope_type', 'store_id', 'category_id', 'room_id'], 'idx_package_prices_scope');
            $table->index('legacy_store_price_id', 'idx_package_prices_legacy_store_price');
            $table->index(['business_type', 'enabled'], 'idx_package_prices_business_enabled');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_prices');
    }
};
