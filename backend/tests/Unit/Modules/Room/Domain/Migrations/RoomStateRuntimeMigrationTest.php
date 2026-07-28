<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Domain\Migrations;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoomStateRuntimeMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/room',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_room_state_logs_contains_required_audit_columns(): void
    {
        $this->assertTrue(Schema::hasTable('room_state_logs'));

        foreach (['from_status', 'to_status', 'reason', 'operator_type', 'operator_id', 'source', 'trace_id'] as $column) {
            $this->assertTrue(Schema::hasColumn('room_state_logs', $column), "Missing room_state_logs column: {$column}");
        }
    }

    public function test_room_status_projection_tracks_runtime_state_outside_rooms_table(): void
    {
        $this->assertTrue(Schema::hasTable('room_status_projections'));
        $this->assertTrue(Schema::hasColumn('room_status_projections', 'current_state'));
        $this->assertTrue(Schema::hasColumn('room_status_projections', 'last_action'));
        $this->assertFalse(Schema::hasColumn('rooms', 'current_state'));
        $this->assertFalse(Schema::hasColumn('rooms', 'trace_id'));
    }
}
