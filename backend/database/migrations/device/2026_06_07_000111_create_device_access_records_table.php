<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_access_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('order_no', 64)->nullable();
            $table->string('result_code', 64)->nullable();
            $table->string('result_status', 32)->default('success');
            $table->string('person_name', 64)->nullable();
            $table->string('credential_type', 32)->nullable();
            $table->string('credential_value', 128)->nullable();
            $table->unsignedBigInteger('captured_media_id')->nullable();
            $table->string('abnormal_reason', 128)->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'occurred_at'], 'idx_device_access_records_device_time');
            $table->index('order_no', 'idx_device_access_records_order_no');
            $table->index('result_status', 'idx_device_access_records_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_access_records');
    }
};
