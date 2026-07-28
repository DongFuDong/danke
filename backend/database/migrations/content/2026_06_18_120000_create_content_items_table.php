<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_items', function (Blueprint $table): void {
            $table->id();
            $table->string('content_type', 32)->comment('banner/popup/announcement/faq/activity_topic/new_store_opening/user_guide');
            $table->string('placement_code', 64)->comment('Display placement code');
            $table->string('title', 160)->comment('Content title');
            $table->string('slug', 160)->nullable()->comment('Optional route slug');
            $table->string('summary', 500)->nullable()->comment('Summary copy');
            $table->string('cover_image_url', 2000)->nullable()->comment('Cover image');
            $table->string('link_url', 2000)->nullable()->comment('Primary jump target');
            $table->string('link_label', 64)->nullable()->comment('Primary CTA label');
            $table->longText('body')->nullable()->comment('Rich text or markdown body');
            $table->string('status', 32)->default('draft')->comment('draft/scheduled/published/offline');
            $table->unsignedInteger('sort_order')->default(0)->comment('Display order');
            $table->string('display_scope_type', 32)->default('platform')->comment('platform/stores');
            $table->json('display_scope_store_ids')->nullable()->comment('Reserved store scope list');
            $table->json('tags')->nullable()->comment('Content tags');
            $table->json('payload')->nullable()->comment('Type specific extension payload');
            $table->timestamp('publish_at')->nullable()->comment('Publish time');
            $table->timestamp('offline_at')->nullable()->comment('Offline time');
            $table->unsignedBigInteger('created_by')->nullable()->comment('Admin operator id');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Admin operator id');
            $table->unsignedBigInteger('published_by')->nullable()->comment('Admin operator id');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['content_type', 'status'], 'idx_content_items_type_status');
            $table->index(['placement_code', 'status'], 'idx_content_items_placement_status');
            $table->index(['display_scope_type'], 'idx_content_items_scope_type');
            $table->index(['sort_order'], 'idx_content_items_sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_items');
    }
};
