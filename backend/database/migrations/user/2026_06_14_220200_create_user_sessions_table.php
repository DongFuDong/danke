<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('session_id', 128);
            $table->string('access_token', 191)->nullable();
            $table->string('refresh_token', 191)->nullable();
            $table->string('client_type', 32)->default('miniapp');
            $table->string('wechat_openid', 128)->nullable();
            $table->string('status', 32)->default('active');
            $table->string('request_ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('session_id', 'uk_user_sessions_session_id');
            $table->index('user_id', 'idx_user_sessions_user');
            $table->index('status', 'idx_user_sessions_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sessions');
    }
};
