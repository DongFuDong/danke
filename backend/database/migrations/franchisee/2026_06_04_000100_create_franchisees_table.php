<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchisees', function (Blueprint $table): void {
            // Legacy hy_com mapping:
            // - hy_com.id -> legacy_com_id
            // - hy_com.com_name -> name
            // - hy_com.status -> status
            // - hy_com.agent_id -> parent_franchisee_id (later projected into relation table)
            // - hy_com.balance / hy_com.agent_balance should not stay here long-term; first draft keeps no wallet columns.
            $table->id();
            $table->unsignedBigInteger('legacy_com_id')->nullable()->comment('Legacy mapping: hy_com.id');
            $table->string('name', 128)->comment('Legacy mapping: hy_com.com_name');
            $table->string('status', 32)->default('draft')->comment('Legacy mapping: hy_com.status');
            $table->unsignedBigInteger('parent_franchisee_id')->nullable()->comment('Draft mapping: hy_com.agent_id');
            $table->string('contact_name', 64)->nullable()->comment('Draft mapping: hy_com.realname');
            $table->string('contact_mobile', 32)->nullable()->comment('Draft mapping: hy_com.phone');
            $table->string('settlement_subject_name', 128)->nullable()->comment('Draft mapping for payout/settlement profile split from hy_com');
            $table->text('remarks')->nullable()->comment('Draft mapping: hy_com.remark');
            $table->timestamps();
            $table->softDeletes();

            $table->unique('legacy_com_id', 'uk_franchisees_legacy_com');
            $table->index('status', 'idx_franchisees_status');
            $table->index('parent_franchisee_id', 'idx_franchisees_parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchisees');
    }
};
