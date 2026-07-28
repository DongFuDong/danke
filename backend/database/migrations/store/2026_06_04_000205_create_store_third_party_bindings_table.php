<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_third_party_bindings', function (Blueprint $table): void {
            // StoreCenter draft:
            // - replaces douyin_store_id / mt_store_id / mj_org_id style scattered fields
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->string('channel', 32)->comment('douyin/meituan/mj/other');
            $table->string('business_type', 32)->default('general')->comment('Scoped business type');
            $table->string('binding_status', 32)->default('draft');
            $table->string('external_store_id', 128)->nullable();
            $table->string('external_shop_id', 128)->nullable();
            $table->string('external_org_id', 128)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('bound_at')->nullable();
            $table->timestamp('unbound_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_id', 'idx_store_third_party_bindings_store');
            $table->index('channel', 'idx_store_third_party_bindings_channel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_third_party_bindings');
    }
};
