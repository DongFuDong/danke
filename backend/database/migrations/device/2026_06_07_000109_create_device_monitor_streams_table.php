<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_monitor_streams', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('stream_type', 32);
            $table->string('vendor_code', 32)->nullable();
            $table->text('play_url');
            $table->timestamp('expires_at')->nullable();
            $table->string('stream_status', 32)->default('ready');
            $table->json('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'stream_type'], 'idx_device_monitor_streams_device_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_monitor_streams');
    }
};
