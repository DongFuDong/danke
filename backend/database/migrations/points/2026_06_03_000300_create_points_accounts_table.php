<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('points_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('scope_type', 32)->default('platform');
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->unsignedBigInteger('available_points')->default(0);
            $table->unsignedBigInteger('frozen_points')->default(0);
            $table->unsignedBigInteger('expiring_points')->default(0);
            $table->unsignedBigInteger('total_earned_points')->default(0);
            $table->unsignedBigInteger('total_spent_points')->default(0);
            $table->unsignedBigInteger('total_expired_points')->default(0);
            $table->dateTime('next_expire_at')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->string('status', 32)->default('active');
            $table->unsignedBigInteger('legacy_member_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'scope_type', 'scope_id'], 'uk_points_accounts_user_scope');
            $table->index(['scope_type', 'scope_id'], 'idx_points_accounts_scope');
            $table->index('status', 'idx_points_accounts_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points_accounts');
    }
};
