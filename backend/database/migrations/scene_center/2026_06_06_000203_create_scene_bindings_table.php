<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_bindings', function (Blueprint $table): void {
            $table->id();
            $table->string('scene_code', 64);
            $table->unsignedBigInteger('scene_version_id');
            $table->string('binding_scope_type', 32);
            $table->unsignedBigInteger('binding_scope_id')->nullable();
            $table->string('room_type_code', 64)->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('enabled_flag')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scene_code', 'binding_scope_type', 'binding_scope_id'], 'idx_scene_bindings_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_bindings');
    }
};
