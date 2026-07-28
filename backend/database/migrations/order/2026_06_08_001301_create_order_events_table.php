<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_no', 64);
            $table->string('order_no', 64);
            $table->string('event_name', 128);
            $table->json('payload')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('event_no', 'uk_order_events_no');
            $table->index(['order_no', 'occurred_at'], 'idx_order_events_order_occurred');
            $table->index(['order_no', 'event_name'], 'idx_order_events_order_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
    }
};
