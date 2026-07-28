<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_protocols', function (Blueprint $table): void {
            $table->id();
            $table->string('protocol_no', 64);
            $table->string('name', 128);
            $table->string('protocol_type', 64);
            $table->string('protocol_profile_code', 64)->default('none');
            $table->string('gateway_type_code', 64)->default('none');
            $table->boolean('enabled_flag')->default(true);
            $table->json('config')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique('protocol_no', 'uk_device_protocols_no');
            $table->index(['protocol_type', 'enabled_flag'], 'idx_device_protocols_type_enabled');
            $table->index('protocol_profile_code', 'idx_device_protocols_profile');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_protocols');
    }
};
