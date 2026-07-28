<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_statement_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_no', 64);
            $table->string('channel_type', 32);
            $table->string('statement_type', 32)->comment('payment/refund/withdraw');
            $table->date('statement_date');
            $table->string('source_type', 32)->default('pull')->comment('pull/import');
            $table->unsignedInteger('record_count')->default(0);
            $table->string('status', 32)->default('draft');
            $table->timestamps();

            $table->unique('batch_no', 'uk_channel_statement_batches_no');
            $table->index(['channel_type', 'statement_date'], 'idx_channel_statement_batches_channel_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_statement_batches');
    }
};
