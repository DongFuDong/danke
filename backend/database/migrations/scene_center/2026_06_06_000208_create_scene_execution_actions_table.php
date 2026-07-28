<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_execution_actions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('execution_id');
            $table->unsignedBigInteger('scene_action_id')->nullable();
            $table->unsignedBigInteger('target_device_id')->nullable();
            $table->unsignedBigInteger('target_binding_id')->nullable();
            $table->string('command_no', 128)->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('result_code', 64)->nullable();
            $table->string('result_message', 255)->nullable();
            $table->json('snapshot_before_json')->nullable();
            $table->json('snapshot_after_json')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['execution_id', 'status'], 'idx_scene_execution_actions_execution_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_execution_actions');
    }
};
