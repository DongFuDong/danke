<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposit_rules', function (Blueprint $table): void {
            // PricingCenter draft:
            // - deposit policy is separated from segment price truth so waiver rules can evolve independently
            $table->id();
            $table->string('scope_type', 32)->comment('store/category/room');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('price_rule_id')->nullable();
            $table->decimal('deposit_amount', 10, 2)->default('0.00');
            $table->string('deposit_mode', 32)->default('required');
            $table->json('waiver_duration_minutes')->nullable();
            $table->json('waiver_package_ids')->nullable();
            $table->json('waiver_member_card_ids')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->boolean('enabled')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope_type', 'store_id', 'category_id', 'room_id'], 'idx_deposit_rules_scope');
            $table->index(['effective_from', 'effective_to'], 'idx_deposit_rules_effective_window');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_rules');
    }
};
