<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_no', 64)->unique();
            $table->string('scope_type', 32)->comment('store / category(room_type) / room');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable()->comment('Maps to room_types.id in D6-01');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('billing_strategy', 32)->default('minute')->comment('minute / package_block');
            $table->string('business_type', 32)->default('general');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->boolean('enabled_flag')->default(true);
            $table->integer('priority')->default(0);
            $table->json('meta')->nullable()->comment('Legacy trace, migration payload, and reserved diagnostics');
            $table->timestamps();

            $table->index(['scope_type', 'store_id'], 'idx_billing_rules_scope_store');
            $table->index(['scope_type', 'category_id'], 'idx_billing_rules_scope_category');
            $table->index(['scope_type', 'room_id'], 'idx_billing_rules_scope_room');
            $table->index(['business_type', 'enabled_flag'], 'idx_billing_rules_business_enabled');
            $table->index(['effective_from', 'effective_to'], 'idx_billing_rules_effective_range');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_rules');
    }
};
