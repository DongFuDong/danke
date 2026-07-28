<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_status_logs', function (Blueprint $table): void {
            // Legacy hy_com mapping draft:
            // - hy_com.status only stored current state; this table preserves future state transitions explicitly.
            $table->id();
            $table->unsignedBigInteger('franchisee_id');
            $table->string('from_status', 32);
            $table->string('to_status', 32);
            $table->string('reason', 255);
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index('franchisee_id', 'idx_franchisee_status_logs_franchisee');
            $table->index('to_status', 'idx_franchisee_status_logs_to_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_status_logs');
    }
};
