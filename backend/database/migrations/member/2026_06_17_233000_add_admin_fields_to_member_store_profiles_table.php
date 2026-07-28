<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_store_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('member_store_profiles', 'admin_remark')) {
                $table->string('admin_remark', 500)->nullable()->after('nick_name');
            }

            if (! Schema::hasColumn('member_store_profiles', 'last_service_note')) {
                $table->string('last_service_note', 500)->nullable()->after('admin_remark');
            }
        });
    }

    public function down(): void
    {
        Schema::table('member_store_profiles', function (Blueprint $table): void {
            if (Schema::hasColumn('member_store_profiles', 'last_service_note')) {
                $table->dropColumn('last_service_note');
            }

            if (Schema::hasColumn('member_store_profiles', 'admin_remark')) {
                $table->dropColumn('admin_remark');
            }
        });
    }
};
