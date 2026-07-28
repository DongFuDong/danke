<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_snapshots', function (Blueprint $table): void {
            $table->string('snapshot_type', 32)->default('preview')->after('scenario');
            $table->index(['snapshot_type'], 'idx_billing_snapshots_snapshot_type');
        });
    }

    public function down(): void
    {
        Schema::table('billing_snapshots', function (Blueprint $table): void {
            $table->dropIndex('idx_billing_snapshots_snapshot_type');
            $table->dropColumn('snapshot_type');
        });
    }
};
