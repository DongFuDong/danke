<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_tags', function (Blueprint $table): void {
            // D1-01 room master data tags:
            // - old specs/spec_names comma strings are normalized into reusable room tags
            $table->id();
            $table->string('code', 64);
            $table->string('name', 128);
            $table->string('tag_group', 64)->default('general');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('enabled_flag')->default(true);
            $table->json('display_meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('code', 'uk_room_tags_code');
            $table->index('tag_group', 'idx_room_tags_group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_tags');
    }
};
