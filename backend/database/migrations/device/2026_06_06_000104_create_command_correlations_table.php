<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('command_correlations', function (Blueprint $table): void {
            $table->id();
            $table->string('command_no', 64);
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('message_id', 128)->nullable();
            $table->string('serial', 128)->nullable();
            $table->string('vendor_request_no', 128)->nullable();
            $table->string('device_sn', 128)->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->index('command_no', 'idx_command_correlations_command_no');
            $table->index('message_id', 'idx_command_correlations_message_id');
            $table->index('serial', 'idx_command_correlations_serial');
            $table->index('vendor_request_no', 'idx_command_correlations_vendor_request_no');
            $table->index('device_sn', 'idx_command_correlations_device_sn');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('command_correlations');
    }
};
