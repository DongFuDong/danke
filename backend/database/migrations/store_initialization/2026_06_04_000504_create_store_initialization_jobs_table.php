<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_initialization_jobs', function (Blueprint $table): void {
            // StoreInitialization draft:
            // - template_snapshot freezes the template content used by this job so later template edits do not affect initialized stores
            $table->id();
            $table->unsignedBigInteger('store_template_id')->nullable();
            $table->string('job_no', 64);
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('attempt_count')->default(0);
            $table->string('current_step', 64)->default('queued');
            $table->json('request_payload')->nullable();
            $table->json('template_snapshot');
            $table->json('result_summary')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('job_no', 'uk_store_initialization_jobs_job_no');
            $table->index(['status', 'current_step'], 'idx_store_initialization_jobs_status_step');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_initialization_jobs');
    }
};
