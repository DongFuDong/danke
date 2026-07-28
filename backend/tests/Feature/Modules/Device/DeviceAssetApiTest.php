<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Device;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeviceAssetApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/store',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/room',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/device',
            '--realpath' => false,
            '--force' => true,
        ]);

        $this->seedStoresAndRooms();
    }

    public function test_admin_can_create_device_and_list_assets(): void
    {
        $createResponse = $this->postJson('/api/admin/devices', [
            'device_no' => 'DEV-LOCK-001',
            'name' => 'Door Lock A01',
            'store_id' => 1,
            'device_kind' => 'room_device',
            'device_type' => 'access_control',
            'device_type_code' => 'door_lock',
            'status' => 'active',
            'online_status' => 'online',
            'serial_no' => 'LOCK-SN-001',
            'external_device_id' => 'legacy-lock-001',
            'metadata' => [
                'brand' => 'eggshell',
            ],
            'protocol' => [
                'name' => 'MQTT Lock Protocol',
                'protocol_type' => 'mqtt',
                'protocol_profile_code' => 'mqtt_standard',
                'gateway_type_code' => 'mqtt',
                'enabled_flag' => true,
                'config' => [
                    'topic' => '/stores/1/devices/lock',
                ],
            ],
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.device.device_no', 'DEV-LOCK-001')
            ->assertJsonPath('data.device.store_id', 1)
            ->assertJsonPath('data.device.online_status', 'online')
            ->assertJsonPath('data.protocol.protocol_type', 'mqtt')
            ->assertJsonPath('data.protocol.protocol_profile_code', 'mqtt_standard');

        $deviceId = (int) $createResponse->json('data.device.id');
        $protocolId = (int) $createResponse->json('data.protocol.id');

        $this->assertSame(1, DB::table('devices')->where('id', $deviceId)->count());
        $this->assertSame($protocolId, (int) DB::table('devices')->where('id', $deviceId)->value('device_protocol_id'));
        $this->assertSame(1, DB::table('device_protocols')->where('id', $protocolId)->count());
        $this->assertSame(1, DB::table('device_status_logs')->where('device_id', $deviceId)->count());
        $this->assertSame(
            'device_created',
            DB::table('device_status_logs')->where('device_id', $deviceId)->value('event_code')
        );

        $listResponse = $this->getJson('/api/admin/devices?store_id=1&device_type_code=door_lock&online_status=online');

        $listResponse
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $deviceId)
            ->assertJsonPath('data.items.0.device_no', 'DEV-LOCK-001')
            ->assertJsonPath('data.items.0.protocol.id', $protocolId)
            ->assertJsonPath('data.items.0.current_room_id', null);
    }

    public function test_admin_can_bind_room_and_filter_list_by_room(): void
    {
        $deviceId = $this->createDeviceAsset(deviceNo: 'DEV-LOCK-002');

        $bindResponse = $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceId), [
            'room_id' => 301,
            'metadata' => [
                'source' => 'manual_asset_binding',
            ],
        ]);

        $bindResponse
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.binding.device_id', $deviceId)
            ->assertJsonPath('data.binding.room_id', 301)
            ->assertJsonPath('data.binding.store_id', 1)
            ->assertJsonPath('data.binding.active_flag', true)
            ->assertJsonPath('data.previous_binding', null);

        $listResponse = $this->getJson('/api/admin/devices?room_id=301');

        $listResponse
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $deviceId)
            ->assertJsonPath('data.items.0.current_room_id', 301)
            ->assertJsonPath('data.items.0.current_binding.room_id', 301);
    }

    public function test_duplicate_binding_same_room_returns_conflict(): void
    {
        $deviceId = $this->createDeviceAsset(deviceNo: 'DEV-LOCK-003');

        $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceId), [
            'room_id' => 301,
        ])->assertOk();

        $duplicateResponse = $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceId), [
            'room_id' => 301,
        ]);

        $duplicateResponse
            ->assertConflict()
            ->assertJsonPath('code', 160409)
            ->assertJsonPath('message', 'device already bound to room')
            ->assertJsonPath('data.reason', 'duplicate_room_binding')
            ->assertJsonPath('data.device_id', $deviceId)
            ->assertJsonPath('data.room_id', 301);
    }

    public function test_cross_store_room_binding_returns_conflict(): void
    {
        $deviceId = $this->createDeviceAsset(deviceNo: 'DEV-LOCK-004', storeId: 1);

        $response = $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceId), [
            'room_id' => 401,
        ]);

        $response
            ->assertConflict()
            ->assertJsonPath('code', 160410)
            ->assertJsonPath('message', 'room store does not match device store')
            ->assertJsonPath('data.reason', 'cross_store_binding')
            ->assertJsonPath('data.device_store_id', 1)
            ->assertJsonPath('data.room_store_id', 2);
    }

    public function test_room_can_bind_multiple_devices_and_rebinding_deactivates_previous_binding(): void
    {
        $deviceOneId = $this->createDeviceAsset(deviceNo: 'DEV-LOCK-005');
        $deviceTwoId = $this->createDeviceAsset(deviceNo: 'DEV-LOCK-006');

        $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceOneId), [
            'room_id' => 301,
        ])->assertOk();
        $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceTwoId), [
            'room_id' => 301,
        ])->assertOk();

        $rebindResponse = $this->postJson(sprintf('/api/admin/devices/%d/bind-room', $deviceOneId), [
            'room_id' => 302,
        ]);

        $rebindResponse
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.binding.device_id', $deviceOneId)
            ->assertJsonPath('data.binding.room_id', 302)
            ->assertJsonPath('data.previous_binding.room_id', 301);

        $deviceOneBindings = DB::table('device_binds')
            ->where('device_id', $deviceOneId)
            ->orderBy('id')
            ->get(['room_id', 'active_flag', 'unbound_at'])
            ->map(static fn (object $row): array => [
                'room_id' => (int) $row->room_id,
                'active_flag' => (int) $row->active_flag,
                'unbound_at' => $row->unbound_at,
            ])
            ->all();

        $this->assertCount(2, $deviceOneBindings);
        $this->assertSame(301, $deviceOneBindings[0]['room_id']);
        $this->assertSame(0, $deviceOneBindings[0]['active_flag']);
        $this->assertNotNull($deviceOneBindings[0]['unbound_at']);
        $this->assertSame(302, $deviceOneBindings[1]['room_id']);
        $this->assertSame(1, $deviceOneBindings[1]['active_flag']);
        $this->assertNull($deviceOneBindings[1]['unbound_at']);

        $roomOneListResponse = $this->getJson('/api/admin/devices?room_id=301');
        $roomOneListResponse
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $deviceTwoId)
            ->assertJsonPath('data.items.0.current_room_id', 301);

        $roomTwoListResponse = $this->getJson('/api/admin/devices?room_id=302');
        $roomTwoListResponse
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $deviceOneId)
            ->assertJsonPath('data.items.0.current_room_id', 302);
    }

    private function createDeviceAsset(
        string $deviceNo,
        int $storeId = 1,
    ): int {
        $response = $this->postJson('/api/admin/devices', [
            'device_no' => $deviceNo,
            'name' => 'Device ' . $deviceNo,
            'store_id' => $storeId,
            'device_kind' => 'room_device',
            'device_type' => 'access_control',
            'device_type_code' => 'door_lock',
            'status' => 'active',
            'online_status' => 'unknown',
            'protocol' => [
                'name' => 'K500 Relay',
                'protocol_type' => 'relay',
                'protocol_profile_code' => 'k500_relay',
                'gateway_type_code' => 'k500',
                'enabled_flag' => true,
                'config' => [
                    'channel' => 1,
                ],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 0);

        return (int) $response->json('data.device.id');
    }

    private function seedStoresAndRooms(): void
    {
        DB::table('stores')->insert([
            [
                'id' => 1,
                'franchisee_id' => 100,
                'code' => 'STORE-001',
                'name' => 'Store One',
                'status' => 'published',
                'open_status' => 'open',
                'primary_business_type' => 'entertainment',
                'store_types' => json_encode(['billiards'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'franchisee_id' => 200,
                'code' => 'STORE-002',
                'name' => 'Store Two',
                'status' => 'published',
                'open_status' => 'open',
                'primary_business_type' => 'entertainment',
                'store_types' => json_encode(['chess_card'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('room_types')->insert([
            [
                'id' => 11,
                'store_id' => 1,
                'name' => 'Billiards Small',
                'code' => 'billiards-small',
                'business_type' => 'billiards',
                'size_type' => 'small',
                'enabled_flag' => 1,
                'sort' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 21,
                'store_id' => 2,
                'name' => 'Chess Large',
                'code' => 'chess-large',
                'business_type' => 'chess_card',
                'size_type' => 'large',
                'enabled_flag' => 1,
                'sort' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('rooms')->insert([
            [
                'id' => 301,
                'store_id' => 1,
                'room_type_id' => 11,
                'name' => 'A01',
                'code' => 'ROOM-A01',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 0,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 302,
                'store_id' => 1,
                'room_type_id' => 11,
                'name' => 'A02',
                'code' => 'ROOM-A02',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 1,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 401,
                'store_id' => 2,
                'room_type_id' => 21,
                'name' => 'B01',
                'code' => 'ROOM-B01',
                'capacity' => 6,
                'status' => 'published',
                'sort' => 0,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
