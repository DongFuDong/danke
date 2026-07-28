<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_anomaly_records', function (Blueprint $table): void {
            $table->id();
            $table->string('anomaly_no', 64)->unique();
            $table->string('billing_snapshot_no', 64)->index();
            $table->string('order_no', 64)->nullable()->index();
            $table->string('anomaly_type', 64)->default('snapshot_projection_mismatch');
            $table->string('status', 32)->default('open');
            $table->json('mismatch_payload')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('detected_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_anomaly_records');
    }
};
