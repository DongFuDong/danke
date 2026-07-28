<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_compensation_tasks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('execution_id');
            $table->string('task_type', 64);
            $table->string('status', 32)->default('pending');
            $table->string('owner_type', 32)->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->string('reason_code', 64)->nullable();
            $table->string('resolution_note', 255)->nullable();
            $table->string('action_code', 64)->nullable();
            $table->string('command_no', 128)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['execution_id', 'status'], 'idx_scene_compensation_tasks_execution_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_compensation_tasks');
    }
};
