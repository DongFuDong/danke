<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_replay_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('replay_run_no', 64)->unique();
            $table->string('billing_snapshot_no', 64)->index();
            $table->string('replay_mode', 64)->comment('EXACT_SNAPSHOT_REPLAY/LATEST_RULE_SIMULATION');
            $table->string('status', 32)->default('pending');
            $table->json('replayed_result')->nullable();
            $table->json('diff_payload')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('replayed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_replay_runs');
    }
};
