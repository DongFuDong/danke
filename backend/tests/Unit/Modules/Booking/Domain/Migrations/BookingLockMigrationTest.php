<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Domain\Migrations;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingLockMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/booking',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_booking_locks_table_contains_lock_lifecycle_columns(): void
    {
        $this->assertTrue(Schema::hasTable('booking_locks'));

        foreach ([
            'lock_no',
            'lock_key',
            'reservation_no',
            'source_no',
            'promoted_order_no',
            'room_id',
            'status',
            'hold_expires_at',
            'block_start_at',
            'block_end_at',
            'idempotency_key',
            'confirmed_at',
            'released_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('booking_locks', $column), "Missing booking_locks column: {$column}");
        }
    }
}
