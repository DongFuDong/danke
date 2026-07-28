<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable()->comment('Store identity');
            $table->unsignedBigInteger('room_id')->comment('Room identity');
            $table->date('slot_date')->comment('Logical slot date requested by frontend');
            $table->dateTime('slot_start_at')->comment('Slot start time');
            $table->dateTime('slot_end_at')->comment('Slot end time');
            $table->boolean('is_available')->default(false)->comment('Calculated availability snapshot');
            $table->string('availability_status', 32)->default('unavailable')->comment('available/unavailable/sold/reserved/out_of_business_hours');
            $table->string('unavailable_reason', 64)->nullable()->comment('room_disabled/outside_business_hours/occupied/cleaning_buffer');
            $table->json('price_payload')->nullable()->comment('Price placeholder or resolved preview snapshot');
            $table->string('source', 32)->default('slot_query')->comment('slot_query/cache/precompute');
            $table->json('meta')->nullable()->comment('Reserved metadata for diagnostics');
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};
