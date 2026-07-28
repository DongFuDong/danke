<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_status_logs', function (Blueprint $table): void {
            // StoreCenter draft:
            // - hy_store.status only records current value; this table preserves future enum transitions.
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->string('from_status', 32);
            $table->string('to_status', 32);
            $table->string('reason', 255);
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('operator_type', 32)->default('system');
            $table->unsignedTinyInteger('legacy_status_code')->nullable()->comment('Legacy hy_store.status snapshot');
            $table->timestamp('occurred_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('store_id', 'idx_store_status_logs_store');
            $table->index('to_status', 'idx_store_status_logs_to_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_status_logs');
    }
};
