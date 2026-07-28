<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_permission_logs', function (Blueprint $table): void {
            // Draft audit log:
            // - records role/permission changes
            // - keeps legacy auth code migration source for traceability
            $table->id();
            $table->unsignedBigInteger('merchant_user_id')->nullable()->comment('Affected merchant user');
            $table->unsignedBigInteger('operator_user_id')->nullable()->comment('Operator who changed permissions');
            $table->unsignedBigInteger('role_id')->nullable()->comment('Affected role');
            $table->unsignedBigInteger('permission_id')->nullable()->comment('Affected permission');
            $table->string('action', 32)->comment('grant/revoke/migrate/sync');
            $table->string('legacy_auth_code', 16)->nullable()->comment('Legacy staff_auth.auth numeric code, only for audit trace');
            $table->json('change_snapshot')->nullable()->comment('Before/after draft snapshot');
            $table->timestamp('occurred_at')->useCurrent()->comment('Audit event time');
            $table->timestamps();

            $table->index('merchant_user_id', 'idx_merchant_permission_logs_user');
            $table->index('operator_user_id', 'idx_merchant_permission_logs_operator');
            $table->index('role_id', 'idx_merchant_permission_logs_role');
            $table->index('permission_id', 'idx_merchant_permission_logs_permission');
            $table->index('action', 'idx_merchant_permission_logs_action');
            $table->index('legacy_auth_code', 'idx_merchant_permission_logs_legacy_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_permission_logs');
    }
};
