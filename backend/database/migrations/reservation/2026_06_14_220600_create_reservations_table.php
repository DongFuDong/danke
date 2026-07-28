<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legacy_source_id')->nullable();
            $table->unsignedBigInteger('legacy_reservation_id')->nullable();
            $table->string('legacy_source_table', 64)->default('hy_prebook');
            $table->string('reservation_no', 64);
            $table->unsignedBigInteger('member_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('origin_room_id')->nullable();
            $table->string('status', 32)->default('pending_payment');
            $table->string('order_type', 32)->nullable();
            $table->string('pay_type', 32)->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamp('original_end_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->json('price_snapshot')->nullable();
            $table->json('active_price_rule_snapshot')->nullable();
            $table->json('payment_snapshot')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('reservation_no', 'uk_reservations_no');
            $table->unique('legacy_source_id', 'uk_reservations_legacy_source');
            $table->index(['member_id', 'status'], 'idx_reservations_member_status');
            $table->index(['store_id', 'status'], 'idx_reservations_store_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
