<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_benefits', function (Blueprint $table): void {
            $table->id();
            $table->string('benefit_no', 64)->unique()->comment('Owned benefit number.');
            $table->unsignedBigInteger('template_id')->nullable()->comment('Source template. Must be separate from owned benefit record.');
            $table->unsignedBigInteger('user_id')->comment('Benefit owner user id.');
            $table->string('benefit_type', 32)->comment('member_card, time_card, coupon, third_party_coupon');
            $table->string('source_type', 32)->nullable()->comment('purchase, free_claim, merchant_grant, third_party_verify placeholder.');
            $table->string('source_id', 64)->nullable()->comment('Upstream source business id placeholder.');
            $table->string('source_no', 64)->nullable()->comment('Upstream source business number placeholder.');
            $table->unsignedBigInteger('franchisee_id')->default(0)->comment('Future franchisee scope placeholder.');
            $table->unsignedBigInteger('store_id')->nullable()->comment('Future store scope placeholder.');
            $table->string('name', 128)->comment('Granted benefit display name.');
            $table->string('status', 32)->default('active')->comment('Owned benefit lifecycle status.');
            $table->unsignedInteger('total_quantity')->default(1)->comment('Granted total quantity or times.');
            $table->unsignedInteger('remaining_quantity')->default(1)->comment('Current remaining quantity or times.');
            $table->unsignedInteger('remaining_minutes')->default(0)->comment('Remaining free minutes placeholder for time-card-like benefits.');
            $table->decimal('remaining_amount', 12, 2)->default(0)->comment('Remaining amount placeholder for coupon-like benefits.');
            $table->dateTime('valid_from')->nullable()->comment('Owned benefit valid from.');
            $table->dateTime('valid_until')->nullable()->comment('Owned benefit valid until.');
            $table->string('source_order_no', 64)->nullable()->comment('Benefit order or source order number.');
            $table->string('third_channel_type', 32)->nullable()->comment('Third-party coupon channel type.');
            $table->string('third_voucher_code', 128)->nullable()->comment('Third-party voucher or coupon code.');
            $table->string('third_verify_id', 128)->nullable()->comment('Third-party verification id.');
            $table->json('third_payload')->nullable()->comment('Third-party extension payload.');
            $table->json('rule_snapshot')->nullable()->comment('Rule snapshot at grant time.');
            $table->unsignedBigInteger('legacy_card_id')->nullable()->comment('Legacy owned card mapping.');
            $table->timestamps();

            $table->index(['user_id', 'status'], 'idx_member_benefits_user_status');
            $table->index(['template_id', 'benefit_type'], 'idx_member_benefits_template_type');
            $table->index(['source_type', 'source_id'], 'idx_member_benefits_source');
            $table->index(['third_channel_type', 'third_voucher_code'], 'idx_member_benefits_third_coupon');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_benefits');
    }
};
