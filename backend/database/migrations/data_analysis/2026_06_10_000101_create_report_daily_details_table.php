<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_daily_details', function (Blueprint $table): void {
            $table->id();
            $table->date('stat_date');
            $table->string('owner_scope_type', 32);
            $table->unsignedBigInteger('owner_scope_id')->default(0);
            $table->string('subject_type', 32);
            $table->unsignedBigInteger('subject_id')->default(0);
            $table->string('subject_name', 128)->default('');
            $table->string('detail_type', 32);
            $table->string('metric_code', 64);
            $table->decimal('metric_value', 14, 4)->default(0);
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique(
                ['stat_date', 'owner_scope_type', 'owner_scope_id', 'subject_type', 'subject_id', 'detail_type', 'metric_code'],
                'uk_report_daily_details_unique'
            );
            $table->index(['stat_date', 'detail_type', 'metric_code'], 'idx_report_daily_details_lookup');
            $table->index(['owner_scope_type', 'owner_scope_id', 'detail_type'], 'idx_report_daily_details_owner');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_daily_details');
    }
};
