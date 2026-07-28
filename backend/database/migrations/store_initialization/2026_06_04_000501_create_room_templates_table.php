<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_templates', function (Blueprint $table): void {
            // StoreInitialization draft:
            // - room naming and counts must come from templates, not hard-coded service defaults
            $table->id();
            $table->unsignedBigInteger('store_template_id');
            $table->string('category_name', 64);
            $table->string('business_type', 32);
            $table->string('room_prefix', 16);
            $table->unsignedInteger('room_count')->default(0);
            $table->unsignedInteger('start_sequence')->default(1);
            $table->boolean('requires_separate_category')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_template_id', 'idx_room_templates_store_template');
            $table->index(['business_type', 'room_prefix'], 'idx_room_templates_business_prefix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_templates');
    }
};
