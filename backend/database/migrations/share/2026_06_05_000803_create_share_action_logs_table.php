<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_action_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_link_id')->nullable();
            $table->unsignedBigInteger('share_grant_id')->nullable();
            $table->unsignedBigInteger('share_visitor_id')->nullable();
            $table->string('resource_type', 32)->nullable();
            $table->string('resource_no', 64)->nullable();
            $table->string('action_type', 64);
            $table->string('actor_type', 32)->default('system');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('result', 32)->default('accepted');
            $table->string('control_token_fingerprint', 128)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['share_link_id', 'action_type'], 'idx_share_action_logs_link_action');
            $table->index(['resource_type', 'resource_no'], 'idx_share_action_logs_resource');
            $table->index(['actor_type', 'actor_id'], 'idx_share_action_logs_actor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_action_logs');
    }
};
