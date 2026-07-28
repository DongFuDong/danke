<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_growth_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('member_profile_id');
            $table->string('event_type', 64);
            $table->string('source_module', 32);
            $table->string('source_id', 64)->default('');
            $table->decimal('change_value', 12, 2);
            $table->decimal('before_value', 12, 2);
            $table->decimal('after_value', 12, 2);
            $table->unsignedBigInteger('level_before_id')->nullable();
            $table->unsignedBigInteger('level_after_id')->nullable();
            $table->json('rule_snapshot')->nullable();
            $table->string('remark', 500)->default('');
            $table->dateTime('occurred_at');
            $table->timestamp('created_at');

            $table->unique(['event_type', 'source_module', 'source_id'], 'uk_member_growth_logs_source_event');
            $table->index(['user_id', 'occurred_at'], 'idx_member_growth_logs_user_time');
            $table->index('member_profile_id', 'idx_member_growth_logs_profile_id');
            $table->index('event_type', 'idx_member_growth_logs_event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_growth_logs');
    }
};
