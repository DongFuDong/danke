<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_config_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('group_code', 64)->comment('Config group code');
            $table->string('config_key', 128)->comment('Config entry key within group');
            $table->string('value_type', 32)->default('string')->comment('string/boolean/number/json');
            $table->json('value_json')->nullable()->comment('Stored override value');
            $table->boolean('is_secret')->default(false)->comment('Whether value is sensitive');
            $table->string('risk_level', 16)->default('low')->comment('low/medium/high');
            $table->string('client_surface', 64)->nullable()->comment('shared/admin/user/merchant');
            $table->string('description', 255)->nullable()->comment('Entry description');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Admin operator id');
            $table->timestamps();

            $table->unique(['group_code', 'config_key'], 'uk_system_config_entries_group_key');
            $table->index(['group_code'], 'idx_system_config_entries_group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_config_entries');
    }
};
