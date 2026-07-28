<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('billing_snapshot_no', 64)->unique();
            $table->string('scenario', 64);
            $table->string('quote_token', 128)->nullable()->index();
            $table->string('version_fingerprint', 128)->nullable()->index();
            $table->string('order_no', 64)->nullable()->index();
            $table->string('parent_order_no', 64)->nullable()->index();
            $table->string('renewal_no', 64)->nullable()->index();
            $table->json('request_payload')->nullable();
            $table->json('billing_result')->nullable();
            $table->json('price_breakdown')->nullable();
            $table->json('legacy_snapshot_payload')->nullable();
            $table->timestamp('quote_expires_at')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_snapshots');
    }
};
