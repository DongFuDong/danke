<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_rule_templates', function (Blueprint $table): void {
            // StoreInitialization draft:
            // - default price rules for newly initialized stores must come from templates and be snapshotted into jobs
            $table->id();
            $table->unsignedBigInteger('store_template_id');
            $table->string('business_type', 32);
            $table->string('scope_type', 32)->default('category');
            $table->string('rule_name', 128);
            $table->json('segments');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_template_id', 'idx_price_rule_templates_store_template');
            $table->index(['business_type', 'scope_type'], 'idx_price_rule_templates_business_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_rule_templates');
    }
};
