<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_accounts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('username', 64)->unique()->comment('平台账号登录名');
            $table->string('display_name', 128)->comment('平台账号显示名称');
            $table->string('password_hash', 255)->comment('平台账号密码哈希');
            $table->string('role_code', 64)->default('platform_admin')->comment('平台角色编码');
            $table->string('status', 32)->default('active')->comment('账号状态：active/disabled/draft');
            $table->timestamp('last_login_at')->nullable()->comment('最近登录时间');
            $table->timestamp('password_changed_at')->nullable()->comment('最近修改密码时间');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_accounts');
    }
};
