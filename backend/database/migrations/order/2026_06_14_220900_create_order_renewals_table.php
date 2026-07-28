<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_renewals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legacy_source_id')->nullable();
            $table->unsignedBigInteger('legacy_order_id')->nullable();
            $table->string('renewal_no', 64);
            $table->string('order_no', 64)->nullable();
            $table->unsignedBigInteger('member_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('status', 32)->default('paid');
            $table->unsignedBigInteger('duration_seconds')->default(0);
            $table->decimal('requested_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->json('price_snapshot')->nullable();
            $table->json('meta')->nullable();

            $table->unique('renewal_no', 'uk_order_renewals_no');
            $table->unique('legacy_source_id', 'uk_order_renewals_legacy_source');
            $table->index('order_no', 'idx_order_renewals_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_renewals');
    }
};
