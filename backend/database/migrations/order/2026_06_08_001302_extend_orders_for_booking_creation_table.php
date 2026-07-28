<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'booking_lock_no')) {
                $table->string('booking_lock_no', 64)->nullable()->after('room_id');
            }

            if (! Schema::hasColumn('orders', 'reservation_no')) {
                $table->string('reservation_no', 64)->nullable()->after('booking_lock_no');
            }

            if (! Schema::hasColumn('orders', 'source_no')) {
                $table->string('source_no', 64)->nullable()->after('reservation_no');
            }

            if (! Schema::hasColumn('orders', 'source_channel')) {
                $table->string('source_channel', 32)->nullable()->after('source_no');
            }

            if (! Schema::hasColumn('orders', 'idempotency_key')) {
                $table->string('idempotency_key', 128)->nullable()->after('source_channel');
            }

            $table->unique('booking_lock_no', 'uk_orders_booking_lock_no');
            $table->unique('idempotency_key', 'uk_orders_idempotency_key');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'booking_lock_no')) {
                $table->dropUnique('uk_orders_booking_lock_no');
                $table->dropColumn('booking_lock_no');
            }

            if (Schema::hasColumn('orders', 'idempotency_key')) {
                $table->dropUnique('uk_orders_idempotency_key');
                $table->dropColumn('idempotency_key');
            }

            if (Schema::hasColumn('orders', 'reservation_no')) {
                $table->dropColumn('reservation_no');
            }

            if (Schema::hasColumn('orders', 'source_no')) {
                $table->dropColumn('source_no');
            }

            if (Schema::hasColumn('orders', 'source_channel')) {
                $table->dropColumn('source_channel');
            }
        });
    }
};
