<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            // D1-01 room master data:
            // - hy_carport.id -> legacy_carport_id
            // - hy_carport.store_id -> store_id
            // - hy_carport.carport_cate_id -> room_type_id
            // - hy_carport.carport_name -> name
            // - hy_carport.number/code -> code
            // Runtime room state, pricing, device bindings, and order relations must stay outside this table.
            $table->id();
            $table->unsignedBigInteger('legacy_carport_id')->nullable();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('room_type_id');
            $table->string('name', 128);
            $table->string('code', 64);
            $table->unsignedInteger('capacity')->default(1);
            $table->string('status', 32)->default('draft')->comment('Master-data lifecycle only, not runtime room state');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('enabled_flag')->default(true);
            $table->json('display_meta')->nullable()->comment('Display-only fields such as cover, subtitle, feature summary');
            $table->json('decision_meta')->nullable()->comment('Business judgement fields such as gender_limit, reservation_notice');
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_id', 'idx_rooms_store');
            $table->index('room_type_id', 'idx_rooms_room_type');
            $table->index('status', 'idx_rooms_status');
            $table->index(['store_id', 'sort'], 'idx_rooms_store_sort');
            $table->unique('code', 'uk_rooms_code');
            $table->unique(['store_id', 'name'], 'uk_rooms_store_name');
            $table->unique('legacy_carport_id', 'uk_rooms_legacy_carport');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
