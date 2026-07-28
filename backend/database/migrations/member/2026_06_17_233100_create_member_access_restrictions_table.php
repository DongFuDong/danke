<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_access_restrictions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('restriction_type', 32)->comment('forbid_open_table / forbid_booking');
            $table->string('status', 32)->default('active');
            $table->string('reason', 500)->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'restriction_type', 'status'], 'idx_member_access_restrictions_user_type_status');
            $table->index(['store_id', 'status'], 'idx_member_access_restrictions_store_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_access_restrictions');
    }
};
