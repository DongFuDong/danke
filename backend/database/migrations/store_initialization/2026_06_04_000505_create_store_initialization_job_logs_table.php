<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_initialization_job_logs', function (Blueprint $table): void {
            // StoreInitialization draft:
            // - every step must leave a log row so failures can be located and retried from the right phase
            $table->id();
            $table->unsignedBigInteger('store_initialization_job_id');
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('step', 64);
            $table->string('status', 32);
            $table->text('message')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index('store_initialization_job_id', 'idx_store_initialization_job_logs_job');
            $table->index(['step', 'status'], 'idx_store_initialization_job_logs_step_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_initialization_job_logs');
    }
};
