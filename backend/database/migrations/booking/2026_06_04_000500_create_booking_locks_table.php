<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_locks', function (Blueprint $table): void {
            $table->id();
            $table->string('lock_no', 64)->comment('Readable booking lock number');
            $table->string('lock_key', 191)->comment('Slot identity derived from room + time range');
            $table->string('reservation_no', 64)->nullable()->comment('Linked reservation number when available');
            $table->string('source_no', 64)->nullable()->comment('Source business number such as reservation/order/renewal number');
            $table->string('promoted_order_no', 64)->nullable()->comment('Order number after the hold is promoted to formal occupancy');
            $table->unsignedBigInteger('store_id')->nullable()->comment('Store identity');
            $table->unsignedBigInteger('room_id')->comment('Booked room identity');
            $table->string('lock_type', 32)->default('hold')->comment('hold/confirmed/cleaning_buffer/system_block');
            $table->string('status', 32)->default('held')->comment('held/promoted/released/expired');
            $table->string('active_token', 64)->nullable()->comment('Hold token for release or confirm');
            $table->string('idempotency_key', 128)->nullable()->comment('Client idempotency key for repeated lock requests');
            $table->dateTime('block_start_at')->comment('Blocked range start');
            $table->dateTime('block_end_at')->comment('Blocked range end');
            $table->dateTime('hold_expires_at')->nullable()->comment('Temporary hold expiration');
            $table->dateTime('confirmed_at')->nullable()->comment('When hold became promoted occupancy');
            $table->dateTime('released_at')->nullable()->comment('When block was released');
            $table->unsignedInteger('cleaning_buffer_minutes')->default(30)->comment('Cleaning buffer minutes after reservation');
            $table->string('source', 32)->default('booking')->comment('booking/reschedule/renew/system');
            $table->json('meta')->nullable()->comment('Draft snapshot for request context and later backfill');
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('booking_locks');
    }
};
