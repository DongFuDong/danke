<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table): void {
            // StoreCenter draft:
            // - hy_store.id -> legacy_store_id
            // - hy_store.com_id -> franchisee_id
            // - hy_store.store_name -> name
            // - hy_store.status -> status (mapped through StoreStatus enum)
            // - hy_store.type -> primary_business_type/store_types
            $table->id();
            $table->unsignedBigInteger('legacy_store_id')->nullable()->comment('Legacy mapping: hy_store.id');
            $table->unsignedBigInteger('franchisee_id')->comment('Legacy mapping: hy_store.com_id');
            $table->string('code', 64)->nullable()->comment('Readable store code draft');
            $table->string('name', 128)->comment('Legacy mapping: hy_store.store_name');
            $table->string('status', 32)->default('draft')->comment('Enum value from StoreStatus');
            $table->string('open_status', 32)->default('closed')->comment('Business open/closed snapshot');
            $table->string('primary_business_type', 32)->default('general')->comment('Primary business type');
            $table->json('store_types')->nullable()->comment('Supported business types, legacy hy_store.type');
            $table->string('contact_name', 64)->nullable()->comment('Operational contact');
            $table->string('contact_mobile', 32)->nullable()->comment('Operational mobile');
            $table->decimal('geo_lat', 10, 7)->nullable()->comment('Latitude');
            $table->decimal('geo_lng', 10, 7)->nullable()->comment('Longitude');
            $table->timestamp('published_at')->nullable()->comment('Store published time');
            $table->timestamp('renewed_at')->nullable()->comment('Service renewal time');
            $table->timestamp('expired_at')->nullable()->comment('Service expiry time');
            $table->json('meta')->nullable()->comment('Draft extension payload');
            $table->timestamps();
            $table->softDeletes();

            $table->unique('legacy_store_id', 'uk_stores_legacy_store');
            $table->index('franchisee_id', 'idx_stores_franchisee');
            $table->index('status', 'idx_stores_status');
            $table->index('primary_business_type', 'idx_stores_business_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
