<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_profiles', function (Blueprint $table): void {
            // StoreCenter draft:
            // - display fields from hy_store split out of stores aggregate root
            // - keeps address and text presentation concerns separate from core lifecycle data
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->string('display_name', 128)->nullable();
            $table->string('short_name', 64)->nullable();
            $table->string('service_phone', 32)->nullable();
            $table->string('province', 64)->nullable();
            $table->string('city', 64)->nullable();
            $table->string('district', 64)->nullable();
            $table->string('address_line', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('notice')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('store_id', 'uk_store_profiles_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_profiles');
    }
};
