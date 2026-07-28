<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_operation_logs')) {
            return;
        }

        Schema::create('order_operation_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('operation_no', 64);
            $table->string('order_no', 64);
            $table->string('operation_type', 64);
            $table->string('operator_type', 32);
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->json('payload')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('operation_no', 'uk_order_operation_logs_no');
            $table->index(['order_no', 'occurred_at'], 'idx_order_operation_logs_order_occurred');
            $table->index(['order_no', 'operation_type'], 'idx_order_operation_logs_order_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_operation_logs');
    }
};
