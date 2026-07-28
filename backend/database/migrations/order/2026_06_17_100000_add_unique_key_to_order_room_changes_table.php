<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_room_changes')) {
            return;
        }

        DB::statement(<<<'SQL'
DELETE duplicate_rows
FROM order_room_changes duplicate_rows
INNER JOIN order_room_changes keep_rows
    ON duplicate_rows.order_no <=> keep_rows.order_no
    AND duplicate_rows.changed_at <=> keep_rows.changed_at
    AND duplicate_rows.id > keep_rows.id
SQL);

        Schema::table('order_room_changes', function ($table): void {
            $table->unique(['order_no', 'changed_at'], 'uk_order_room_changes_order_changed_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('order_room_changes')) {
            return;
        }

        Schema::table('order_room_changes', function ($table): void {
            $table->dropUnique('uk_order_room_changes_order_changed_at');
        });
    }
};
