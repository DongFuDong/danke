<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benefit_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('template_no', 64)->unique()->comment('Reusable benefit template number.');
            $table->string('benefit_type', 32)->comment('member_card, time_card, coupon, third_party_coupon');
            $table->string('name', 128)->comment('Template display name.');
            $table->string('status', 32)->default('draft')->comment('Template lifecycle status.');
            $table->unsignedInteger('stock_total')->default(0)->comment('Draft stock placeholder for B-stage inventory control.');
            $table->unsignedInteger('stock_used')->default(0)->comment('Draft consumed stock placeholder.');
            $table->unsignedInteger('claim_limit_per_user')->default(0)->comment('Draft per-user claim limit placeholder. 0 means no limit defined yet.');
            $table->json('rule_snapshot')->nullable()->comment('Template rule draft snapshot.');
            $table->dateTime('valid_from')->nullable()->comment('Optional global valid from.');
            $table->dateTime('valid_until')->nullable()->comment('Optional global valid until.');
            $table->unsignedBigInteger('legacy_card_id')->nullable()->comment('Legacy card template mapping.');
            $table->timestamps();

            $table->index(['benefit_type', 'status'], 'idx_benefit_templates_type_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benefit_templates');
    }
};
