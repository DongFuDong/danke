<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_state_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('log_no', 64);
            $table->string('order_no', 64);
            $table->string('state_machine', 191);
            $table->string('from_state', 64);
            $table->string('to_state', 64);
            $table->string('action', 64);
            $table->json('context')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('log_no', 'uk_order_state_logs_no');
            $table->index(['order_no', 'occurred_at'], 'idx_order_state_logs_order_occurred');
            $table->index(['order_no', 'to_state'], 'idx_order_state_logs_order_state');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_state_logs');
    }
};
