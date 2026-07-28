<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('run_no', 64);
            $table->string('run_type', 32)->comment('payment/refund/withdraw/supplementary');
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('item_count')->default(0);
            $table->unsignedInteger('difference_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique('run_no', 'uk_reconciliation_runs_no');
            $table->index(['run_type', 'status'], 'idx_reconciliation_runs_type_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_runs');
    }
};
