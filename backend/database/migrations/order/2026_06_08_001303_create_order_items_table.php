<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_items')) {
            return;
        }

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->string('order_no', 64);
            $table->string('item_type', 32);
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->string('resource_name', 191)->default('');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('line_amount', 12, 2)->default(0);
            $table->string('source_channel', 32)->nullable();
            $table->json('price_snapshot')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_no', 'item_type'], 'idx_order_items_order_type');
            $table->index(['room_id', 'start_at', 'end_at'], 'idx_order_items_room_range');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
