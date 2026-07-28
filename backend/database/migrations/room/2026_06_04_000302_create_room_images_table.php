<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_images', function (Blueprint $table): void {
            // RoomCenter draft:
            // - replaces pic/cover/covers style legacy fields with structured image records
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->string('image_type', 32)->default('gallery')->comment('list/cover/gallery/qr');
            $table->text('image_url');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('room_id', 'idx_room_images_room');
            $table->index('image_type', 'idx_room_images_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_images');
    }
};
