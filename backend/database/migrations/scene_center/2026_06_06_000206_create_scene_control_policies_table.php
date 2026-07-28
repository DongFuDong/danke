<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scene_control_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('policy_code', 64)->unique();
            $table->string('actor_role_code', 64);
            $table->string('scene_code', 64);
            $table->json('allowed_target_selectors_json')->nullable();
            $table->json('allowed_command_types_json')->nullable();
            $table->boolean('requires_share_control_token')->default(false);
            $table->boolean('requires_store_scope')->default(false);
            $table->boolean('requires_order_ownership')->default(false);
            $table->boolean('approval_required_flag')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['actor_role_code', 'scene_code'], 'idx_scene_control_policies_role_scene');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scene_control_policies');
    }
};
