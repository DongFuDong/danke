<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_rule_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('discount_rule_set_id');
            $table->string('item_code', 64);
            $table->string('asset_type', 32);
            $table->string('discount_mode', 32)->default('deduct_amount');
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->integer('free_duration_seconds')->default(0);
            $table->integer('priority')->default(0);
            $table->boolean('enabled')->default(true);
            $table->json('rule_payload')->nullable();
            $table->timestamps();

            $table->index(['discount_rule_set_id', 'asset_type'], 'idx_discount_rule_items_set_asset');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_rule_items');
    }
};
