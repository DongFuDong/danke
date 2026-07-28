<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_operation_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('refund_no', 64)->index();
            $table->string('operation_type', 32)->index();
            $table->string('operator_type', 32);
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->text('remark')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_operation_logs');
    }
};
