<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_actions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('scene_version_id');
            $table->unsignedInteger('sequence_no');
            $table->string('action_code', 64);
            $table->string('action_type', 32);
            $table->string('target_selector_code', 64)->nullable();
            $table->string('command_type', 64)->nullable();
            $table->json('business_payload_json')->nullable();
            $table->string('success_condition', 64)->default('COMMAND_ACCEPTED');
            $table->unsignedInteger('delay_seconds')->default(0);
            $table->unsignedInteger('timeout_seconds')->default(30);
            $table->boolean('continue_on_failure')->default(false);
            $table->boolean('critical_flag')->default(false);
            $table->string('rollback_action_ref', 64)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scene_version_id', 'sequence_no'], 'idx_scene_actions_version_sequence');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_actions');
    }
};
