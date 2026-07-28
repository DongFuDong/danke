<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_store_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('store_id');
            $table->string('nick_name', 128)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'store_id'], 'uk_member_store_profiles_user_store');
            $table->index('store_id', 'idx_member_store_profiles_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_store_profiles');
    }
};
