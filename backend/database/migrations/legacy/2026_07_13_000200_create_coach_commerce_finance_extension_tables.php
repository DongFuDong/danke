<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recharge_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('franchisee_id')->nullable();
            $table->string('plan_code', 64);
            $table->string('plan_name', 128);
            $table->decimal('pay_amount', 12, 2)->default(0);
            $table->decimal('gift_amount', 12, 2)->default(0);
            $table->decimal('coupon_threshold_amount', 12, 2)->default(0);
            $table->decimal('coupon_discount_amount', 12, 2)->default(0);
            $table->unsignedInteger('coupon_quantity')->default(0);
            $table->unsignedInteger('coupon_valid_days')->default(0);
            $table->string('status', 32)->default('active');
            $table->unsignedBigInteger('legacy_recharge_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('plan_code', 'uk_recharge_plans_code');
            $table->unique('legacy_recharge_id', 'uk_recharge_plans_legacy');
        });

        Schema::create('coach_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('display_name', 128);
            $table->string('avatar_url', 2000)->nullable();
            $table->string('mobile', 32)->nullable();
            $table->string('gender', 16)->default('unknown');
            $table->string('level_code', 32)->default('level_1');
            $table->decimal('expected_hourly_price', 12, 2)->default(0);
            $table->decimal('actual_hourly_price', 12, 2)->default(0);
            $table->string('city_code', 64)->nullable();
            $table->decimal('lat', 10, 6)->default(0);
            $table->decimal('lng', 10, 6)->default(0);
            $table->text('bio')->nullable();
            $table->unsignedBigInteger('legacy_coach_user_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_coach_user_id', 'uk_coach_profiles_legacy');
        });

        Schema::create('coach_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_profile_id');
            $table->string('status', 32)->default('active');
            $table->string('identity_no', 255)->nullable();
            $table->string('identity_reverse_no', 255)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('coach_profile_id', 'uk_coach_accounts_profile');
        });

        Schema::create('coach_profile_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_profile_id');
            $table->string('image_url', 2000);
            $table->unsignedBigInteger('legacy_drawing_id')->nullable();
            $table->timestamps();

            $table->unique('legacy_drawing_id', 'uk_coach_profile_images_legacy');
        });

        Schema::create('coach_store_bindings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_profile_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('total_income_amount', 12, 2)->default(0);
            $table->string('status', 32)->default('pending');
            $table->unsignedBigInteger('legacy_binding_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_binding_id', 'uk_coach_store_bindings_legacy');
        });

        Schema::create('coach_schedule_slots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_profile_id');
            $table->string('schedule_type', 32)->default('workday');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedBigInteger('legacy_slot_id')->nullable();
            $table->timestamps();

            $table->unique('legacy_slot_id', 'uk_coach_schedule_slots_legacy');
        });

        Schema::create('coach_wallet_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_profile_id');
            $table->decimal('available_balance', 12, 2)->default(0);
            $table->decimal('total_income_amount', 12, 2)->default(0);
            $table->decimal('total_withdraw_amount', 12, 2)->default(0);
            $table->decimal('total_refund_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique('coach_profile_id', 'uk_coach_wallet_accounts_profile');
        });

        Schema::create('coach_wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_wallet_account_id');
            $table->unsignedBigInteger('coach_profile_id');
            $table->string('transaction_no', 64);
            $table->string('transaction_type', 32)->default('income');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('before_balance', 12, 2)->default(0);
            $table->decimal('after_balance', 12, 2)->default(0);
            $table->string('order_no', 64)->nullable();
            $table->unsignedBigInteger('legacy_account_log_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('transaction_no', 'uk_coach_wallet_transactions_no');
            $table->unique('legacy_account_log_id', 'uk_coach_wallet_transactions_legacy');
        });

        Schema::create('coach_service_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_no', 64);
            $table->unsignedBigInteger('coach_profile_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->decimal('pay_amount', 12, 2)->default(0);
            $table->decimal('store_amount', 12, 2)->default(0);
            $table->decimal('coach_amount', 12, 2)->default(0);
            $table->string('status', 32)->default('pending_payment');
            $table->string('refund_status', 32)->default('none');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedBigInteger('legacy_order_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('order_no', 'uk_coach_service_orders_no');
            $table->unique('legacy_order_id', 'uk_coach_service_orders_legacy');
        });

        Schema::create('coach_refunds', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('coach_service_order_id')->nullable();
            $table->string('refund_no', 64);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->string('status', 32)->default('pending');
            $table->string('channel_refund_no', 128)->nullable();
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('legacy_order_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('refund_no', 'uk_coach_refunds_no');
            $table->unique('legacy_order_id', 'uk_coach_refunds_legacy');
        });

        Schema::create('goods_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('category_name', 128);
            $table->unsignedBigInteger('franchisee_id')->nullable();
            $table->unsignedBigInteger('legacy_category_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_category_id', 'uk_goods_categories_legacy');
        });

        Schema::create('goods_spus', function (Blueprint $table): void {
            $table->id();
            $table->string('spu_no', 64);
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('franchisee_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('goods_name', 255);
            $table->string('status', 32)->default('draft');
            $table->string('goods_type', 32)->default('normal');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('line_price', 12, 2)->default(0);
            $table->decimal('express_fee', 12, 2)->default(0);
            $table->unsignedInteger('stock_total')->default(0);
            $table->unsignedInteger('sales_total')->default(0);
            $table->string('cover_url', 2000)->nullable();
            $table->json('images')->nullable();
            $table->text('detail')->nullable();
            $table->unsignedBigInteger('legacy_goods_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('spu_no', 'uk_goods_spus_no');
            $table->unique('legacy_goods_id', 'uk_goods_spus_legacy');
        });

        Schema::create('goods_skus', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('spu_id');
            $table->string('sku_no', 64);
            $table->string('spec_name', 255)->nullable();
            $table->unsignedInteger('stock_total')->default(0);
            $table->unsignedInteger('sales_total')->default(0);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('line_price', 12, 2)->default(0);
            $table->string('image_url', 2000)->nullable();
            $table->unsignedBigInteger('legacy_spec_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('sku_no', 'uk_goods_skus_no');
            $table->unique('legacy_spec_id', 'uk_goods_skus_legacy');
        });

        Schema::create('goods_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_no', 64);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('franchisee_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('status', 32)->default('pending_payment');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('total_points', 12, 2)->default(0);
            $table->unsignedBigInteger('legacy_order_group_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('ordered_at')->nullable();
            $table->timestamps();

            $table->unique('order_no', 'uk_goods_orders_no');
            $table->unique('legacy_order_group_id', 'uk_goods_orders_legacy_group');
        });

        Schema::create('goods_order_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('goods_order_id');
            $table->unsignedBigInteger('spu_id')->nullable();
            $table->unsignedBigInteger('sku_id')->nullable();
            $table->string('goods_name', 255);
            $table->string('spec_name', 255)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('total_points', 12, 2)->default(0);
            $table->unsignedBigInteger('legacy_order_goods_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_order_goods_id', 'uk_goods_order_items_legacy');
        });

        Schema::create('logistics_companies', function (Blueprint $table): void {
            $table->id();
            $table->string('company_code', 64);
            $table->string('company_name', 255);
            $table->string('status', 32)->default('active');
            $table->unsignedBigInteger('legacy_logistics_id')->nullable();
            $table->timestamps();

            $table->unique('company_code', 'uk_logistics_companies_code');
            $table->unique('legacy_logistics_id', 'uk_logistics_companies_legacy');
        });

        Schema::create('logistics_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('goods_order_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('express_no', 128)->nullable();
            $table->string('consign_no', 128)->nullable();
            $table->string('status', 32)->default('in_transit');
            $table->string('contact_mobile', 32)->nullable();
            $table->unsignedBigInteger('legacy_order_id')->nullable();
            $table->json('track_payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('legacy_order_id', 'uk_logistics_records_legacy_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_records');
        Schema::dropIfExists('logistics_companies');
        Schema::dropIfExists('goods_order_items');
        Schema::dropIfExists('goods_orders');
        Schema::dropIfExists('goods_skus');
        Schema::dropIfExists('goods_spus');
        Schema::dropIfExists('goods_categories');
        Schema::dropIfExists('coach_refunds');
        Schema::dropIfExists('coach_service_orders');
        Schema::dropIfExists('coach_wallet_transactions');
        Schema::dropIfExists('coach_wallet_accounts');
        Schema::dropIfExists('coach_schedule_slots');
        Schema::dropIfExists('coach_store_bindings');
        Schema::dropIfExists('coach_profile_images');
        Schema::dropIfExists('coach_accounts');
        Schema::dropIfExists('coach_profiles');
        Schema::dropIfExists('recharge_plans');
    }
};
