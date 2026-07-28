<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_templates', function (Blueprint $table): void {
            // StoreInitialization draft:
            // - device naming and room-level attachment must come from template rows
            $table->id();
            $table->unsignedBigInteger('store_template_id');
            $table->string('business_type', 32);
            $table->unsignedInteger('device_type');
            $table->string('name_pattern', 128);
            $table->boolean('per_room')->default(true);
            $table->boolean('enabled')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_template_id', 'idx_device_templates_store_template');
            $table->index(['business_type', 'device_type'], 'idx_device_templates_business_device');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_templates');
    }
};
