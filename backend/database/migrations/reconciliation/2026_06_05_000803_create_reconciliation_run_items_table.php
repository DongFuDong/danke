<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_run_items', function (Blueprint $table): void {
            $table->id();
            $table->string('run_no', 64);
            $table->string('business_key', 128);
            $table->string('status', 32)->default('matched');
            $table->json('local_fact')->nullable();
            $table->json('channel_fact')->nullable();
            $table->timestamps();

            $table->index('run_no', 'idx_reconciliation_run_items_run');
            $table->index('business_key', 'idx_reconciliation_run_items_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_run_items');
    }
};
