<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_differences', function (Blueprint $table): void {
            $table->id();
            $table->string('difference_no', 64);
            $table->string('run_no', 64);
            $table->string('run_type', 32);
            $table->string('business_key', 128);
            $table->string('difference_type', 64);
            $table->string('status', 32)->default('pending');
            $table->json('local_fact')->nullable();
            $table->json('channel_fact')->nullable();
            $table->timestamps();

            $table->unique('difference_no', 'uk_reconciliation_differences_no');
            $table->index(['run_no', 'status'], 'idx_reconciliation_differences_run_status');
            $table->index('difference_type', 'idx_reconciliation_differences_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_differences');
    }
};
