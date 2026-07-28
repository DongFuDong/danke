<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Room;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoomMasterDataMigrationTest extends TestCase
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

    public function test_room_master_tables_are_created_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('room_types'));
        $this->assertTrue(Schema::hasTable('rooms'));
        $this->assertTrue(Schema::hasTable('room_tags'));
        $this->assertTrue(Schema::hasTable('room_tag_relations'));

        foreach (['store_id', 'room_type_id', 'name', 'code', 'capacity', 'status', 'sort', 'enabled_flag'] as $column) {
            $this->assertTrue(Schema::hasColumn('rooms', $column), "Missing rooms column: {$column}");
        }
    }

    public function test_rooms_table_does_not_mix_runtime_pricing_or_device_columns(): void
    {
        foreach (['current_order_id', 'price', 'base_price', 'over_price', 'device_id', 'room_state'] as $column) {
            $this->assertFalse(Schema::hasColumn('rooms', $column), "Unexpected master-data column: {$column}");
        }
    }

    public function test_room_code_must_be_globally_unique(): void
    {
        DB::table('room_types')->insert([
            'store_id' => 1,
            'name' => 'Billiards Small',
            'code' => 'billiards-small',
            'business_type' => 'billiards',
            'size_type' => 'small',
            'sort' => 0,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rooms')->insert([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A01',
            'code' => 'ROOM-A01',
            'capacity' => 4,
            'status' => 'draft',
            'sort' => 0,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('rooms')->insert([
            'store_id' => 2,
            'room_type_id' => 1,
            'name' => 'B01',
            'code' => 'ROOM-A01',
            'capacity' => 6,
            'status' => 'draft',
            'sort' => 1,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_room_name_must_be_unique_within_same_store(): void
    {
        DB::table('room_types')->insert([
            'store_id' => 1,
            'name' => 'Billiards Medium',
            'code' => 'billiards-medium',
            'business_type' => 'billiards',
            'size_type' => 'medium',
            'sort' => 0,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rooms')->insert([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'VIP-01',
            'code' => 'ROOM-VIP-01',
            'capacity' => 4,
            'status' => 'draft',
            'sort' => 0,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('rooms')->insert([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'VIP-01',
            'code' => 'ROOM-VIP-02',
            'capacity' => 6,
            'status' => 'draft',
            'sort' => 1,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_duplicate_room_type_name_in_same_store_is_rejected(): void
    {
        DB::table('room_types')->insert([
            'store_id' => 2,
            'name' => 'Chess Large',
            'code' => 'chess-large',
            'business_type' => 'chess_card',
            'size_type' => 'large',
            'sort' => 0,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('room_types')->insert([
            'store_id' => 2,
            'name' => 'Chess Large',
            'code' => 'chess-large-2',
            'business_type' => 'chess_card',
            'size_type' => 'large',
            'sort' => 1,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
