<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_visitors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_link_id');
            $table->unsignedBigInteger('share_grant_id')->nullable();
            $table->string('visitor_no', 64);
            $table->unsignedBigInteger('visitor_user_id')->nullable();
            $table->string('display_name', 128)->default('');
            $table->string('permission_level', 32)->default('readonly');
            $table->string('status', 32)->default('active');
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('last_controlled_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique('visitor_no', 'uk_share_visitors_no');
            $table->index(['share_link_id', 'status'], 'idx_share_visitors_link_status');
            $table->index(['visitor_user_id', 'status'], 'idx_share_visitors_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_visitors');
    }
};
