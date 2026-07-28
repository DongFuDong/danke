<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Domain\Migrations;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingRuleSlotMigrationTest extends TestCase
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

    public function test_booking_rules_table_contains_rule_scope_and_value_columns(): void
    {
        $this->assertTrue(Schema::hasTable('booking_rules'));

        foreach (['store_id', 'room_id', 'rule_key', 'rule_scope', 'rule_value', 'enabled_flag'] as $column) {
            $this->assertTrue(Schema::hasColumn('booking_rules', $column), "Missing booking_rules column: {$column}");
        }
    }

    public function test_booking_slots_table_contains_availability_and_reason_columns(): void
    {
        $this->assertTrue(Schema::hasTable('booking_slots'));

        foreach (['room_id', 'slot_date', 'slot_start_at', 'slot_end_at', 'is_available', 'unavailable_reason', 'price_payload'] as $column) {
            $this->assertTrue(Schema::hasColumn('booking_slots', $column), "Missing booking_slots column: {$column}");
        }
    }
}
