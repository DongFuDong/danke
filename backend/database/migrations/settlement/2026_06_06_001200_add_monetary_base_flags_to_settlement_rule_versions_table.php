<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlement_rule_versions', function (Blueprint $table): void {
            $table->string('settlement_base_mode', 64)->default('channel_paid_only')->after('status');
            $table->boolean('include_principal_balance_flag')->default(false)->after('settlement_base_mode');
            $table->boolean('include_gift_balance_flag')->default(false)->after('include_principal_balance_flag');
            $table->boolean('include_third_party_subsidy_flag')->default(false)->after('include_gift_balance_flag');
        });
    }

    public function down(): void
    {
        Schema::table('settlement_rule_versions', function (Blueprint $table): void {
            $table->dropColumn([
                'settlement_base_mode',
                'include_principal_balance_flag',
                'include_gift_balance_flag',
                'include_third_party_subsidy_flag',
            ]);
        });
    }
};
