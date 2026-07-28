<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_media_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('log_id')->nullable();
            $table->unsignedBigInteger('alert_work_item_id')->nullable();
            $table->string('record_type', 32);
            $table->text('record_url');
            $table->text('cover_url')->nullable();
            $table->string('vendor_record_no', 128)->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'record_type'], 'idx_device_media_records_device_type');
            $table->index('alert_work_item_id', 'idx_device_media_records_work_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_media_records');
    }
};
