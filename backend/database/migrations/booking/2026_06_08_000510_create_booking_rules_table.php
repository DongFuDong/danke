<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable()->comment('Store scope; null means platform/global fallback');
            $table->unsignedBigInteger('room_id')->nullable()->comment('Room scope override when present');
            $table->string('rule_key', 64)->comment('Readable rule code such as business_hours / cleaning_buffer_minutes');
            $table->string('rule_scope', 32)->default('store')->comment('platform/store/room');
            $table->json('rule_value')->nullable()->comment('Structured rule payload for slot calculation');
            $table->boolean('enabled_flag')->default(true)->comment('Whether this rule row is active');
            $table->timestamp('effective_start_at')->nullable()->comment('Optional start of validity window');
            $table->timestamp('effective_end_at')->nullable()->comment('Optional end of validity window');
            $table->string('source', 32)->default('manual')->comment('manual/migration/system');
            $table->json('meta')->nullable()->comment('Reserved metadata for legacy trace and audit');
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('booking_rules');
    }
};
