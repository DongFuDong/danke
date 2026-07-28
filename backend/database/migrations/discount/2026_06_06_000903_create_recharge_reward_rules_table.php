<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recharge_reward_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_no', 64)->unique();
            $table->string('rule_name', 128);
            $table->unsignedBigInteger('store_id')->nullable();
            $table->decimal('threshold_amount', 12, 2)->default(0);
            $table->string('reward_type', 32)->default('gift_balance');
            $table->decimal('reward_amount', 12, 2)->default(0);
            $table->json('reward_payload')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['store_id', 'enabled'], 'idx_recharge_reward_rules_store_enabled');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recharge_reward_rules');
    }
};
