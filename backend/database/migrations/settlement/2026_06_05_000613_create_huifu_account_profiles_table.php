<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('huifu_account_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('huifu_account_id')->comment('huifu_accounts.id');
            $table->json('subject_profile')->nullable()->comment('KYC subject profile snapshot');
            $table->json('contact_profile')->nullable()->comment('Contact profile snapshot');
            $table->string('license_no', 64)->nullable()->comment('Business license or identity document');
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();

            $table->index('huifu_account_id', 'idx_huifu_account_profiles_account');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('huifu_account_profiles');
    }
};
