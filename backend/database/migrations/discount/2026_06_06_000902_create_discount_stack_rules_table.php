<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_stack_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('stack_rule_code', 64)->unique();
            $table->string('stack_rule_name', 128);
            $table->string('asset_type_a', 32);
            $table->string('asset_type_b', 32);
            $table->boolean('stackable')->default(false);
            $table->string('conflict_policy', 32)->default('choose_best');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['asset_type_a', 'asset_type_b'], 'idx_discount_stack_rules_assets');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_stack_rules');
    }
};
