<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_links', function (Blueprint $table): void {
            $table->id();
            $table->string('share_code', 64);
            $table->string('share_token', 128)->nullable();
            $table->string('share_control_token', 128)->nullable();
            $table->string('resource_type', 32)->comment('order/booking');
            $table->string('resource_no', 64);
            $table->unsignedBigInteger('owner_user_id');
            $table->string('default_permission_level', 32)->default('readonly');
            $table->string('status', 32)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('share_code', 'uk_share_links_code');
            $table->unique('share_token', 'uk_share_links_token');
            $table->index(['resource_type', 'resource_no'], 'idx_share_links_resource');
            $table->index(['owner_user_id', 'status'], 'idx_share_links_owner_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_links');
    }
};
