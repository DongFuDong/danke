<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_business_hours', function (Blueprint $table): void {
            // StoreCenter draft:
            // - business hours are scoped by business_type to support different operating windows
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->string('business_type', 32)->comment('table_tennis/chess_card/general');
            $table->unsignedTinyInteger('weekday')->nullable()->comment('0-6, nullable means everyday template');
            $table->boolean('enabled')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('cross_day')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'business_type', 'weekday'], 'uk_store_business_hours_unique');
            $table->index('store_id', 'idx_store_business_hours_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_business_hours');
    }
};
