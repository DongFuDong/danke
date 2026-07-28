<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_agent_relation_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('relation_id')->nullable()->comment('franchisee_agent_relations.id');
            $table->string('relation_no', 64)->comment('Relation number snapshot');
            $table->string('action', 32)->comment('created/updated/disabled/reassigned');
            $table->unsignedBigInteger('operator_user_id')->nullable()->comment('Operator id');
            $table->json('before_snapshot')->nullable()->comment('Before state');
            $table->json('after_snapshot')->nullable()->comment('After state');
            $table->text('remark')->nullable()->comment('Operation remark');
            $table->timestamp('occurred_at')->useCurrent()->comment('Operation time');
            $table->timestamps();

            $table->index('relation_id', 'idx_franchisee_agent_relation_logs_relation');
            $table->index('relation_no', 'idx_franchisee_agent_relation_logs_no');
            $table->index('action', 'idx_franchisee_agent_relation_logs_action');
            $table->index('operator_user_id', 'idx_franchisee_agent_relation_logs_operator');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_agent_relation_logs');
    }
};
