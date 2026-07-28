<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_evidences', function (Blueprint $table): void {
            $table->id();
            $table->string('refund_no', 64)->index();
            $table->string('evidence_type', 32);
            $table->string('storage_path', 255);
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_evidences');
    }
};
