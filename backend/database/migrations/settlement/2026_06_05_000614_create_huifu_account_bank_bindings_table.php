<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('huifu_account_bank_bindings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('huifu_account_id')->comment('huifu_accounts.id');
            $table->string('bank_account_no_masked', 64)->comment('Masked bank account number');
            $table->string('bank_account_name', 128)->comment('Bank account holder name');
            $table->string('bank_code', 32)->comment('Channel bank code');
            $table->string('bank_mobile', 32)->nullable()->comment('Reserved bank mobile');
            $table->string('status', 32)->default('pending')->comment('pending/bound/failed/unbound');
            $table->timestamp('bound_at')->nullable();
            $table->timestamps();

            $table->index(['huifu_account_id', 'status'], 'idx_huifu_account_bank_bindings_owner_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('huifu_account_bank_bindings');
    }
};
