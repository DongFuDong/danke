<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('scene_id');
            $table->unsignedInteger('version_no')->default(1);
            $table->string('version_status', 32)->default('active');
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->unsignedInteger('timeout_seconds')->default(30);
            $table->string('rollback_policy_code', 64)->nullable();
            $table->string('concurrency_policy_code', 64)->nullable();
            $table->json('config_json')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scene_id', 'version_status'], 'idx_scene_versions_scene_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_versions');
    }
};
