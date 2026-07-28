<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table): void {
            // D1-01 room master data:
            // - hy_carport_cate.id -> legacy_room_type_id
            // - hy_carport_cate.store_id -> store_id
            // - hy_carport_cate.name -> name
            // - hy_carport_cate.type -> business_type
            // - hy_carport_cate.room_type -> size_type
            // Pricing fields like base_time/base_price/over_price/yajin must stay outside room master data.
            $table->id();
            $table->unsignedBigInteger('legacy_room_type_id')->nullable();
            $table->unsignedBigInteger('store_id');
            $table->string('name', 128);
            $table->string('code', 64)->nullable();
            $table->string('business_type', 32)->default('entertainment_space')->comment('Business-facing room kind enum');
            $table->string('size_type', 32)->default('standard')->comment('Display-facing room size enum');
            $table->string('description', 255)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('enabled_flag')->default(true);
            $table->json('display_meta')->nullable()->comment('Display-only fields such as subtitle, icon, display copy');
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_id', 'idx_room_types_store');
            $table->index('business_type', 'idx_room_types_business_type');
            $table->index('enabled_flag', 'idx_room_types_enabled_flag');
            $table->unique(['store_id', 'name'], 'uk_room_types_store_name');
            $table->unique(['store_id', 'code'], 'uk_room_types_store_code');
            $table->unique('legacy_room_type_id', 'uk_room_types_legacy_room_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};
