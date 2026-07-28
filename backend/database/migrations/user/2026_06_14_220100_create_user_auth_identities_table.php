<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_auth_identities', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('identity_type', 32);
            $table->string('identity_value', 191);
            $table->string('credential_hash', 255)->nullable();
            $table->string('status', 32)->default('active');
            $table->boolean('is_primary')->default(false);
            $table->json('meta')->nullable();
            $table->timestamp('bound_at')->nullable();
            $table->timestamp('unbound_at')->nullable();
            $table->timestamps();

            $table->unique(['identity_type', 'identity_value'], 'uk_user_auth_identities_lookup');
            $table->index('user_id', 'idx_user_auth_identities_user');
            $table->index('status', 'idx_user_auth_identities_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_auth_identities');
    }
};
