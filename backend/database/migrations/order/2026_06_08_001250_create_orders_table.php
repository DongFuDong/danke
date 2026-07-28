<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_no', 64);
            $table->string('order_type', 32);
            $table->string('status', 64);
            $table->unsignedBigInteger('member_id')->nullable();
            $table->unsignedBigInteger('merchant_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->decimal('original_amount', 12, 2)->default(0);
            $table->decimal('final_amount', 12, 2)->default(0);
            $table->timestamp('ordered_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('legacy_source_table', 64)->nullable();
            $table->unsignedBigInteger('legacy_source_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('order_no', 'uk_orders_no');
            $table->index(['member_id', 'status'], 'idx_orders_member_status');
            $table->index(['store_id', 'status'], 'idx_orders_store_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
