<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_rules', function (Blueprint $table): void {
            // PricingCenter draft:
            // - rule scope supports store/category/room hierarchy
            // - version and effective window are first-class fields for future pricing rollouts
            $table->id();
            $table->string('rule_no', 64);
            $table->string('scope_type', 32)->comment('store/category/room');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('business_type', 32)->default('general');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('priority')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['rule_no', 'version'], 'uk_price_rules_rule_no_version');
            $table->index(['scope_type', 'store_id', 'category_id', 'room_id'], 'idx_price_rules_scope');
            $table->index(['business_type', 'enabled'], 'idx_price_rules_business_enabled');
            $table->index(['effective_from', 'effective_to'], 'idx_price_rules_effective_window');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_rules');
    }
};
