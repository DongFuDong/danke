<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_levels', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legacy_level_id')->nullable();
            $table->string('name', 128);
            $table->decimal('required_paid_amount', 12, 2)->default(0);
            $table->decimal('buy_discount_ratio', 8, 4)->default(0);
            $table->decimal('commission_ratio', 8, 4)->default(0);
            $table->string('cover_url', 255)->nullable();
            $table->text('remark')->nullable();
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique('legacy_level_id', 'uk_member_levels_legacy_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_levels');
    }
};
