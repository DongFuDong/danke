<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_room_changes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('order_no', 64)->nullable();
            $table->unsignedBigInteger('from_room_id')->nullable();
            $table->unsignedBigInteger('to_room_id')->nullable();
            $table->string('status', 32)->default('completed');
            $table->string('reason', 255)->nullable();
            $table->timestamp('changed_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('order_no', 'idx_order_room_changes_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_room_changes');
    }
};
