<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_publish_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('config_type', 32);
            $table->string('version_no', 64);
            $table->string('publish_status', 32)->comment('draft / scheduled / active / expired / superseded');
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('published_by')->nullable();
            $table->string('publish_channel', 32)->default('admin_config_center');
            $table->json('publish_snapshot')->nullable();
            $table->timestamps();

            $table->index(['config_type', 'publish_status']);
            $table->index(['effective_from', 'effective_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_publish_logs');
    }
};
