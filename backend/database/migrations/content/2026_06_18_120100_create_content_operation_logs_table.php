<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_operation_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('content_item_id')->comment('Related content item id');
            $table->string('action', 32)->comment('created/updated/published/offlined');
            $table->string('before_status', 32)->nullable()->comment('Status before action');
            $table->string('after_status', 32)->nullable()->comment('Status after action');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('Admin operator id');
            $table->string('operator_name', 128)->nullable()->comment('Admin operator name');
            $table->string('operator_role', 64)->nullable()->comment('Admin role code');
            $table->string('remark', 255)->nullable()->comment('Operation remark');
            $table->json('before_payload')->nullable()->comment('Before payload snapshot');
            $table->json('after_payload')->nullable()->comment('After payload snapshot');
            $table->timestamp('occurred_at')->useCurrent()->comment('Operation time');
            $table->timestamps();

            $table->index(['content_item_id', 'occurred_at'], 'idx_content_logs_item_occurred_at');
            $table->index(['action'], 'idx_content_logs_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_operation_logs');
    }
};
