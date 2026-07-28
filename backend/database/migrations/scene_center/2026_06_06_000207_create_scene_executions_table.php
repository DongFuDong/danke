<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_executions', function (Blueprint $table): void {
            $table->id();
            $table->string('execution_no', 128)->unique();
            $table->string('scene_code', 64);
            $table->unsignedBigInteger('scene_version_id')->nullable();
            $table->string('trigger_event_code', 64);
            $table->string('subject_type', 32);
            $table->string('subject_id', 128)->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('actor_type', 32)->default('system');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->json('context_json')->nullable();
            $table->string('failure_summary', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scene_code', 'status'], 'idx_scene_executions_scene_status');
            $table->index(['subject_type', 'subject_id'], 'idx_scene_executions_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_executions');
    }
};
