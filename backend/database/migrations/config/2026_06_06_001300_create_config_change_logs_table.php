<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_change_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('config_type', 32)->comment('price / discount / settlement');
            $table->string('version_no', 64)->comment('Frozen config version tag');
            $table->string('scope_type', 32)->comment('platform / franchisee / store / category');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('change_action', 32)->comment('draft_save / publish / supersede / rollback');
            $table->json('before_payload')->nullable();
            $table->json('after_payload')->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('operator_type', 32)->default('admin');
            $table->string('trace_id', 64)->nullable();
            $table->timestamps();

            $table->index(['config_type', 'version_no']);
            $table->index(['scope_type', 'scope_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_change_logs');
    }
};
