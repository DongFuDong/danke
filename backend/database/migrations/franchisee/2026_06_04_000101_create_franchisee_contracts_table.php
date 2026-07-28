<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisee_contracts', function (Blueprint $table): void {
            // Legacy hy_com mapping draft:
            // - hy_com.status and old contract-like fields need to be separated here instead of staying on hy_com.
            $table->id();
            $table->unsignedBigInteger('franchisee_id');
            $table->unsignedBigInteger('legacy_com_id')->nullable()->comment('Legacy helper for hy_com based contract migration');
            $table->string('contract_no', 64);
            $table->string('status', 32)->default('draft');
            $table->timestamp('signed_at')->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('franchisee_id', 'idx_franchisee_contracts_franchisee');
            $table->index('status', 'idx_franchisee_contracts_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisee_contracts');
    }
};
