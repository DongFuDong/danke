<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sign_in_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('sign_date');
            $table->dateTime('sign_at');
            $table->string('sign_channel', 32)->default('user_app');
            $table->unsignedBigInteger('reward_points')->default(0);
            $table->unsignedInteger('streak_days')->default(1);
            $table->string('bonus_type', 32)->default('normal');
            $table->unsignedBigInteger('bonus_points')->default(0);
            $table->json('rule_snapshot')->nullable();
            $table->unsignedBigInteger('points_transaction_id')->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'sign_date'], 'uk_sign_in_records_user_sign_date');
            $table->unique('idempotency_key', 'uk_sign_in_records_idempotency');
            $table->index('sign_at', 'idx_sign_in_records_sign_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_in_records');
    }
};
