<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_subscriptions', function (Blueprint $table): void {
            // StoreCenter draft:
            // - old service cycle / expiry semantics hidden in hy_store are projected here.
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('legacy_store_id')->nullable()->comment('Legacy helper for hy_store service-cycle migration');
            $table->string('subscription_type', 32)->default('store_service')->comment('Service/subscription category');
            $table->string('business_type', 32)->default('general')->comment('Supported business type scope');
            $table->string('status', 32)->default('draft');
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('service_started_at')->nullable();
            $table->timestamp('service_expired_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_id', 'idx_store_subscriptions_store');
            $table->index('status', 'idx_store_subscriptions_status');
            $table->index('business_type', 'idx_store_subscriptions_business_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_subscriptions');
    }
};
