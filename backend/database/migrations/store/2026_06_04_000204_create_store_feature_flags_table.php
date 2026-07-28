<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_feature_flags', function (Blueprint $table): void {
            // StoreCenter draft:
            // - business capability toggles should be explicit records, not scattered numeric switches
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->string('business_type', 32)->default('general')->comment('table_tennis/chess_card/general');
            $table->string('feature_code', 64)->comment('Feature code such as booking.enabled');
            $table->boolean('enabled')->default(false);
            $table->string('source', 32)->default('draft')->comment('draft/migrated/manual/system');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'business_type', 'feature_code'], 'uk_store_feature_flags_unique');
            $table->index('store_id', 'idx_store_feature_flags_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_feature_flags');
    }
};
