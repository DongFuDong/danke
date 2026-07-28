<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_records', function (Blueprint $table): void {
            $table->id();
            $table->string('idempotency_key', 128);
            $table->string('scope', 64);
            $table->string('actor_type', 32);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('business_type', 32)->nullable();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('request_hash', 64);
            $table->string('status', 32);
            $table->integer('response_code')->nullable();
            $table->json('response_body')->nullable();
            $table->dateTime('locked_until')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['scope', 'idempotency_key'], 'uk_idempotency_scope_key');
            $table->index(['business_type', 'business_id'], 'idx_idempotency_business');
            $table->index(['status', 'locked_until'], 'idx_idempotency_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_records');
    }
};
