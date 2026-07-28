<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scenes', function (Blueprint $table): void {
            $table->id();
            $table->string('scene_code', 64)->unique();
            $table->string('scene_name', 128);
            $table->string('scene_type', 32);
            $table->string('scope_type', 32);
            $table->string('subject_type', 32);
            $table->string('status', 32)->default('active');
            $table->string('description', 255)->nullable();
            $table->json('config_json')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scenes');
    }
};
