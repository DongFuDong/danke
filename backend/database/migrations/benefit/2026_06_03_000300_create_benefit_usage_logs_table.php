<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benefit_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('usage_no', 64)->unique()->comment('Usage trace number.');
            $table->unsignedBigInteger('member_benefit_id')->comment('Owned benefit id.');
            $table->string('benefit_no', 64)->comment('Owned benefit number snapshot.');
            $table->unsignedBigInteger('template_id')->nullable()->comment('Source template id snapshot.');
            $table->unsignedBigInteger('user_id')->comment('Benefit owner user id.');
            $table->string('action_type', 32)->comment('grant, reserve, use, release, reverse');
            $table->unsignedInteger('quantity')->default(1)->comment('Changed quantity.');
            $table->unsignedInteger('before_balance')->default(0)->comment('Balance before action.');
            $table->unsignedInteger('after_balance')->default(0)->comment('Balance after action.');
            $table->string('source_module', 32)->comment('Caller module such as order.');
            $table->string('source_type', 64)->comment('Caller business type.');
            $table->string('source_id', 64)->nullable()->comment('Caller business id snapshot.');
            $table->string('source_no', 64)->nullable()->comment('Caller business number snapshot.');
            $table->string('idempotency_key', 128)->nullable()->comment('Idempotency key for usage action.');
            $table->string('operator_type', 32)->nullable()->comment('system, admin, user, merchant');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('Operator id.');
            $table->string('remark', 255)->nullable()->comment('Action remark.');
            $table->timestamp('occurred_at')->nullable()->comment('Business action time.');
            $table->timestamps();

            $table->index(['member_benefit_id', 'created_at'], 'idx_benefit_usage_logs_benefit_created');
            $table->index(['source_module', 'source_type', 'source_id'], 'idx_benefit_usage_logs_source');
            $table->unique(['idempotency_key'], 'uk_benefit_usage_logs_idempotency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benefit_usage_logs');
    }
};
