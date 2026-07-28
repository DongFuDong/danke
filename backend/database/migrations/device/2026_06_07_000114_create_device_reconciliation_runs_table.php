<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_reconciliation_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('run_no', 64)->unique();
            $table->string('scope_type', 32)->default('platform');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('status', 32)->default('finished');
            $table->text('summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_reconciliation_runs');
    }
};
