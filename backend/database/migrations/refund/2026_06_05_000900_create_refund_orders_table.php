<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('refund_no', 64)->unique();
            $table->string('business_order_no', 64)->index();
            $table->string('business_type', 32)->index();
            $table->string('status', 32)->index();
            $table->string('channel_type', 32);
            $table->decimal('requested_amount', 12, 2)->default(0);
            $table->decimal('approved_amount', 12, 2)->default(0);
            $table->decimal('succeeded_amount', 12, 2)->default(0);
            $table->string('currency', 8)->default('CNY');
            $table->text('reason')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->boolean('needs_manual_compensation')->default(false);
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_orders');
    }
};
