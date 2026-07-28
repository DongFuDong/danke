<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_tag_relations', function (Blueprint $table): void {
            // D1-01 room master data:
            // - stores room-to-tag relations; never fall back to comma strings again
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('room_tag_id');
            $table->unsignedInteger('sort')->default(0);
            $table->json('display_meta')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'room_tag_id'], 'uk_room_tag_relations_unique');
            $table->index('room_id', 'idx_room_tag_relations_room');
            $table->index('room_tag_id', 'idx_room_tag_relations_tag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_tag_relations');
    }
};
