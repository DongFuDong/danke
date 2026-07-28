<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Room;

use App\Modules\Room\Application\Services\ReservableRoomQueryService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminRoomApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/room',
            '--realpath' => false,
            '--force' => true,
        ]);

        $this->seedRoomTypesAndTags();
    }

    public function test_admin_can_create_show_and_update_room(): void
    {
        $createResponse = $this->postJson('/api/admin/rooms', [
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A01',
            'code' => 'ROOM-A01',
            'capacity' => 4,
            'status' => 'published',
            'sort' => 10,
            'enabled_flag' => true,
            'tag_ids' => [1, 2],
            'display_meta' => ['cover' => '/cover-a01.png'],
            'decision_meta' => ['gender_limit' => 'mixed'],
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.name', 'A01')
            ->assertJsonPath('data.room_type.name', 'Billiards Small')
            ->assertJsonPath('data.current_state.status', 'IDLE')
            ->assertJsonCount(2, 'data.tags');

        $roomId = (int) $createResponse->json('data.id');

        $showResponse = $this->getJson(sprintf('/api/admin/rooms/%d', $roomId));

        $showResponse
            ->assertOk()
            ->assertJsonPath('data.code', 'ROOM-A01')
            ->assertJsonPath('data.display_meta.cover', '/cover-a01.png');

        $updateResponse = $this->putJson(sprintf('/api/admin/rooms/%d', $roomId), [
            'store_id' => 1,
            'room_type_id' => 2,
            'name' => 'VIP-01',
            'code' => 'ROOM-VIP-01',
            'capacity' => 6,
            'status' => 'published',
            'sort' => 20,
            'enabled_flag' => false,
            'tag_ids' => [2],
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.name', 'VIP-01')
            ->assertJsonPath('data.room_type.name', 'Chess Large')
            ->assertJsonPath('data.enabled_flag', false)
            ->assertJsonCount(1, 'data.tags');
    }

    public function test_admin_room_list_supports_store_room_type_state_and_enabled_filters(): void
    {
        $roomOneId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A01',
            'code' => 'ROOM-A01',
            'enabled_flag' => 1,
        ]);
        $roomTwoId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 2,
            'name' => 'B01',
            'code' => 'ROOM-B01',
            'enabled_flag' => 0,
        ]);
        $this->insertRoom([
            'store_id' => 2,
            'room_type_id' => 1,
            'name' => 'C01',
            'code' => 'ROOM-C01',
            'enabled_flag' => 1,
        ]);

        DB::table('room_status_projections')->insert([
            [
                'room_id' => $roomOneId,
                'store_id' => 1,
                'current_state' => 'IDLE',
                'state_version' => 0,
                'source' => 'seed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'room_id' => $roomTwoId,
                'store_id' => 1,
                'current_state' => 'MAINTENANCE',
                'state_version' => 2,
                'source' => 'seed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson('/api/admin/rooms?store_id=1&room_type_id=2&current_state=MAINTENANCE&enabled_flag=0');

        $response
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $roomTwoId)
            ->assertJsonPath('data.items.0.current_state.status', 'MAINTENANCE')
            ->assertJsonPath('data.items.0.enabled_flag', false);
    }

    public function test_admin_can_change_room_state_and_query_state_logs(): void
    {
        $roomId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A01',
            'code' => 'ROOM-A01',
            'status' => 'published',
            'enabled_flag' => 1,
        ]);

        $stateResponse = $this->postJson(sprintf('/api/admin/rooms/%d/state', $roomId), [
            'action' => 'room_marked_maintenance',
            'expected_state_version' => 0,
            'operator_type' => 'staff',
            'operator_id' => 88,
            'reason' => 'repair aircon',
        ]);

        $stateResponse
            ->assertOk()
            ->assertJsonPath('data.to_status', 'MAINTENANCE')
            ->assertJsonPath('data.operator_id', 88)
            ->assertJsonPath('data.source', 'merchant_manual');

        $logsResponse = $this->getJson(sprintf('/api/admin/rooms/%d/state-logs', $roomId));

        $logsResponse
            ->assertOk()
            ->assertJsonPath('data.room_id', $roomId)
            ->assertJsonPath('data.items.0.to_status', 'MAINTENANCE')
            ->assertJsonPath('data.items.0.reason', 'repair aircon')
            ->assertJsonPath('data.items.0.operator_type', 'staff');

        $this->assertSame(
            'published',
            DB::table('rooms')->where('id', $roomId)->value('status')
        );
    }

    public function test_room_detail_contains_recent_state_log_summary(): void
    {
        $roomId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A01',
            'code' => 'ROOM-A01',
            'status' => 'published',
            'enabled_flag' => 1,
        ]);

        $this->postJson(sprintf('/api/admin/rooms/%d/state', $roomId), [
            'action' => 'room_marked_maintenance',
            'expected_state_version' => 0,
            'operator_type' => 'staff',
            'operator_id' => 99,
            'reason' => 'projector repair',
        ])->assertOk();

        $detailResponse = $this->getJson(sprintf('/api/admin/rooms/%d', $roomId));

        $detailResponse
            ->assertOk()
            ->assertJsonPath('data.current_state.status', 'MAINTENANCE')
            ->assertJsonPath('data.recent_state_logs.0.to_status', 'MAINTENANCE')
            ->assertJsonPath('data.recent_state_logs.0.reason', 'projector repair')
            ->assertJsonPath('data.recent_state_logs.0.operator_id', 99);
    }

    public function test_disabled_or_maintenance_rooms_are_not_returned_by_reservable_query_service(): void
    {
        $idleRoomId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A01',
            'code' => 'ROOM-A01',
            'enabled_flag' => 1,
        ]);
        $disabledRoomId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'A02',
            'code' => 'ROOM-A02',
            'enabled_flag' => 0,
        ]);
        $maintenanceRoomId = $this->insertRoom([
            'store_id' => 1,
            'room_type_id' => 2,
            'name' => 'B01',
            'code' => 'ROOM-B01',
            'enabled_flag' => 1,
        ]);

        DB::table('room_status_projections')->insert([
            [
                'room_id' => $idleRoomId,
                'store_id' => 1,
                'current_state' => 'IDLE',
                'state_version' => 0,
                'source' => 'seed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'room_id' => $maintenanceRoomId,
                'store_id' => 1,
                'current_state' => 'MAINTENANCE',
                'state_version' => 1,
                'source' => 'seed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $service = $this->app->make(ReservableRoomQueryService::class);
        $result = $service->search(['store_id' => 1]);

        $this->assertCount(1, $result['items']);
        $this->assertSame($idleRoomId, $result['items'][0]['room_id']);
        $this->assertNotSame($disabledRoomId, $result['items'][0]['room_id']);
    }

    private function seedRoomTypesAndTags(): void
    {
        DB::table('room_types')->insert([
            [
                'id' => 1,
                'store_id' => 1,
                'name' => 'Billiards Small',
                'code' => 'billiards-small',
                'business_type' => 'billiards',
                'size_type' => 'small',
                'sort' => 0,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'store_id' => 1,
                'name' => 'Chess Large',
                'code' => 'chess-large',
                'business_type' => 'chess_card',
                'size_type' => 'large',
                'sort' => 1,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('room_tags')->insert([
            [
                'id' => 1,
                'code' => 'window',
                'name' => 'Window',
                'tag_group' => 'feature',
                'sort' => 0,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'code' => 'aircon',
                'name' => 'Aircon',
                'tag_group' => 'feature',
                'sort' => 1,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertRoom(array $overrides): int
    {
        return (int) DB::table('rooms')->insertGetId(array_merge([
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'Default Room',
            'code' => 'ROOM-DEFAULT',
            'capacity' => 4,
            'status' => 'published',
            'sort' => 0,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
