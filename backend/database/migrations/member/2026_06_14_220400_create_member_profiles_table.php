<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('member_level_id')->nullable();
            $table->decimal('paid_amount_total', 12, 2)->default(0);
            $table->unsignedBigInteger('order_count_total')->default(0);
            $table->unsignedBigInteger('available_points')->default(0);
            $table->unsignedBigInteger('time_long_total')->default(0);
            $table->string('status', 32)->default('active');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('user_id', 'uk_member_profiles_user');
            $table->index('member_level_id', 'idx_member_profiles_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_profiles');
    }
};
