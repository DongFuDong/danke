<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_scope_bindings', function (Blueprint $table): void {
            $table->id();
            $table->string('config_type', 32);
            $table->string('version_no', 64);
            $table->string('scope_type', 32)->comment('platform / franchisee / store / category');
            $table->unsignedBigInteger('franchisee_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedTinyInteger('scope_rank')->default(1);
            $table->json('scope_metadata')->nullable();
            $table->timestamps();

            $table->index(['config_type', 'version_no']);
            $table->index(['scope_type', 'franchisee_id', 'store_id', 'category_id'], 'config_scope_bindings_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_scope_bindings');
    }
};
