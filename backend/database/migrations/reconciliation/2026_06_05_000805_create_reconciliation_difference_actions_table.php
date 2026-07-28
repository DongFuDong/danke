<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_difference_actions', function (Blueprint $table): void {
            $table->id();
            $table->string('difference_no', 64);
            $table->string('action', 64);
            $table->text('remark')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index('difference_no', 'idx_reconciliation_difference_actions_diff');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_difference_actions');
    }
};
