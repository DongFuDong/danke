<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_images', function (Blueprint $table): void {
            // StoreCenter draft:
            // - image_type is mandatory so storefront/map-guide/license assets stay distinguishable
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('legacy_store_pic_id')->nullable()->comment('Legacy hy_store_pic.id');
            $table->string('business_type', 32)->nullable()->comment('Optional business type scope');
            $table->string('image_type', 32)->comment('storefront/map_guide/gallery/license/poster');
            $table->text('image_url')->comment('Resolved media URL/path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_id', 'idx_store_images_store');
            $table->index('image_type', 'idx_store_images_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_images');
    }
};
