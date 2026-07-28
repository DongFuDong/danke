<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_state_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->json('snapshot_json');
            $table->timestamp('cached_at')->nullable();
            $table->timestamps();

            $table->unique('device_id', 'uk_device_state_snapshots_device_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_state_snapshots');
    }
};
