<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_rule_sets', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_set_no', 64)->unique();
            $table->string('rule_set_name', 128);
            $table->string('scope_type', 32)->default('store');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('business_type', 32)->default('general');
            $table->boolean('enabled')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['scope_type', 'store_id', 'category_id', 'room_id'], 'idx_discount_rule_sets_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_rule_sets');
    }
};
