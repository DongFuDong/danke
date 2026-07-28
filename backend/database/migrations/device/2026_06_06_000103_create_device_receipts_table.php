<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_receipts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('receipt_no', 128)->nullable();
            $table->string('source_type', 32);
            $table->string('identity_hash', 64);
            $table->string('command_no', 64)->nullable();
            $table->string('message_id', 128)->nullable();
            $table->string('serial', 128)->nullable();
            $table->string('vendor_request_no', 128)->nullable();
            $table->string('device_sn', 128)->nullable();
            $table->json('raw_payload_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('identity_hash', 'uk_device_receipts_identity_hash');
            $table->index('command_no', 'idx_device_receipts_command_no');
            $table->index('message_id', 'idx_device_receipts_message_id');
            $table->index('serial', 'idx_device_receipts_serial');
            $table->index('vendor_request_no', 'idx_device_receipts_vendor_request_no');
            $table->index('device_sn', 'idx_device_receipts_device_sn');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_receipts');
    }
};
