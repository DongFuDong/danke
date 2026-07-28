<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_trigger_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('trigger_event_code', 64);
            $table->string('trigger_source', 64);
            $table->string('scene_code', 64);
            $table->text('condition_expression')->nullable();
            $table->string('dedupe_key_template', 128)->nullable();
            $table->boolean('enabled_flag')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['trigger_event_code', 'scene_code'], 'idx_scene_trigger_mappings_event_scene');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_trigger_mappings');
    }
};
