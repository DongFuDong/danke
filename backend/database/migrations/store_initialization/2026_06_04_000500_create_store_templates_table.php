<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_templates', function (Blueprint $table): void {
            // StoreInitialization draft:
            // - template owns default store types, room/device/price template references, and staff credential bootstrap mode
            $table->id();
            $table->string('template_no', 64);
            $table->string('name', 128);
            $table->json('store_types');
            $table->string('store_status', 32)->default('draft');
            $table->boolean('enabled')->default(true);
            $table->string('staff_credential_mode', 32)->default('password_setup_required');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('template_no', 'uk_store_templates_template_no');
            $table->index(['enabled', 'store_status'], 'idx_store_templates_enabled_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_templates');
    }
};
