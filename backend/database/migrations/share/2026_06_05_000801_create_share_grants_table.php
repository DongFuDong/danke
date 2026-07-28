<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_grants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_link_id');
            $table->string('grant_no', 64);
            $table->unsignedBigInteger('grantee_user_id')->nullable();
            $table->string('permission_level', 32)->default('readonly');
            $table->json('permission_codes')->nullable();
            $table->boolean('control_enabled')->default(false);
            $table->string('status', 32)->default('active');
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('grant_no', 'uk_share_grants_no');
            $table->index(['share_link_id', 'status'], 'idx_share_grants_link_status');
            $table->index(['grantee_user_id', 'status'], 'idx_share_grants_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_grants');
    }
};
