<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_amount_snapshots', function (Blueprint $table): void {
            $table->unsignedBigInteger('source_billing_snapshot_id')->nullable()->after('snapshot_type');
            $table->index(['source_billing_snapshot_id'], 'idx_order_amount_snapshots_source_billing_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('order_amount_snapshots', function (Blueprint $table): void {
            $table->dropIndex('idx_order_amount_snapshots_source_billing_snapshot');
            $table->dropColumn('source_billing_snapshot_id');
        });
    }
};
