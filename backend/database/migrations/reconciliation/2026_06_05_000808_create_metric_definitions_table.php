<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metric_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('metric_code', 64);
            $table->string('metric_group', 64);
            $table->string('metric_label', 128);
            $table->string('metric_unit', 32)->default('amount');
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique('metric_code', 'uk_metric_definitions_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metric_definitions');
    }
};
