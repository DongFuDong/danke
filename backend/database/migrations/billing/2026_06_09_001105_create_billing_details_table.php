<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_details', function (Blueprint $table): void {
            $table->id();
            $table->string('billing_snapshot_id', 64)->index();
            $table->string('detail_type', 32)->default('time_slice')->comment('time_slice / package_block / minimum_charge / renewal_placeholder / discount_placeholder');
            $table->string('code', 64);
            $table->string('label', 128);
            $table->decimal('amount', 10, 2)->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('detail_payload')->nullable()->comment('Frozen detail explanation payload.');
            $table->timestamps();

            $table->index(['billing_snapshot_id', 'sort_order'], 'idx_billing_details_snapshot_sort');
            $table->index(['billing_snapshot_id', 'detail_type'], 'idx_billing_details_snapshot_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_details');
    }
};
