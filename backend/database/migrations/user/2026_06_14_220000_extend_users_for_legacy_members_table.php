<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('legacy_member_id')->nullable()->after('id');
            $table->string('mobile', 32)->nullable()->after('email');
            $table->string('nickname', 128)->nullable()->after('mobile');
            $table->string('real_name', 128)->nullable()->after('nickname');
            $table->string('avatar_url', 255)->nullable()->after('real_name');
            $table->string('openid', 128)->nullable()->after('avatar_url');
            $table->string('unionid', 128)->nullable()->after('openid');
            $table->unsignedBigInteger('legacy_level_id')->nullable()->after('unionid');
            $table->unsignedBigInteger('legacy_store_id')->nullable()->after('legacy_level_id');
            $table->unsignedBigInteger('legacy_franchisee_id')->nullable()->after('legacy_store_id');
            $table->string('status', 32)->default('active')->after('password');
            $table->json('profile_meta')->nullable()->after('remember_token');

            $table->unique('legacy_member_id', 'uk_users_legacy_member');
            $table->unique('openid', 'uk_users_openid');
            $table->index('mobile', 'idx_users_mobile');
            $table->index('legacy_level_id', 'idx_users_legacy_level');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('uk_users_legacy_member');
            $table->dropUnique('uk_users_openid');
            $table->dropIndex('idx_users_mobile');
            $table->dropIndex('idx_users_legacy_level');

            $table->dropColumn([
                'legacy_member_id',
                'mobile',
                'nickname',
                'real_name',
                'avatar_url',
                'openid',
                'unionid',
                'legacy_level_id',
                'legacy_store_id',
                'legacy_franchisee_id',
                'status',
                'profile_meta',
            ]);
        });
    }
};
