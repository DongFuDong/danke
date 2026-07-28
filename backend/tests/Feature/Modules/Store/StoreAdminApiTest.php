<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Store;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreAdminApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/franchisee',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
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

        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_admin_can_list_stores_with_required_filters(): void
    {
        $alphaFranchiseeId = $this->insertFranchisee([
            'name' => 'Alpha Franchisee',
            'status' => 'active',
        ]);
        $betaFranchiseeId = $this->insertFranchisee([
            'name' => 'Beta Franchisee',
            'status' => 'active',
        ]);

        $alphaStoreId = $this->insertStore($alphaFranchiseeId, [
            'name' => 'Alpha Center',
            'status' => 'active',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'contact_name' => 'Alice',
            'contact_mobile' => '13800138000',
        ]);
        $this->insertStoreProfile($alphaStoreId, [
            'city' => 'Shanghai',
            'district' => 'Pudong',
            'address_line' => 'Alpha Road 88',
            'display_name' => 'Alpha Center Display',
        ]);
        $this->insertDevice($alphaStoreId, 'online');

        $betaStoreId = $this->insertStore($betaFranchiseeId, [
            'name' => 'Beta Center',
            'status' => 'paused',
            'open_status' => 'closed',
            'primary_business_type' => 'table_tennis',
        ]);
        $this->insertStoreProfile($betaStoreId, [
            'city' => 'Hangzhou',
            'district' => 'Xihu',
            'address_line' => 'Beta Road 18',
            'display_name' => 'Beta Center Display',
        ]);
        $this->insertDevice($betaStoreId, 'offline');

        $response = $this->getJson('/api/admin/stores?franchisee_id=' . $alphaFranchiseeId . '&city=Shanghai&status=active&open_status=open&device_online_status=online&keyword=Alpha');

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.meta.total_pages', 1)
            ->assertJsonPath('data.items.0.id', $alphaStoreId)
            ->assertJsonPath('data.items.0.franchisee_id', $alphaFranchiseeId)
            ->assertJsonPath('data.items.0.city', 'Shanghai')
            ->assertJsonPath('data.items.0.status', 'active')
            ->assertJsonPath('data.items.0.status_text', '已启用')
            ->assertJsonPath('data.items.0.open_status_text', '营业中')
            ->assertJsonPath('data.items.0.device_online_status', 'online')
            ->assertJsonPath('data.items.0.device_online_status_text', '在线')
            ->assertJsonPath('data.items.0.device_count', 1)
            ->assertJsonPath('data.supported_business_types.0', 'general');
    }

    public function test_admin_can_show_store_detail_with_business_hours_logs_and_binding_summary(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Detail Franchisee',
            'status' => 'active',
        ]);

        $storeId = $this->insertStore($franchiseeId, [
            'legacy_store_id' => 9527,
            'code' => 'STORE-DETAIL-01',
            'name' => 'Detail Store',
            'status' => 'active',
            'open_status' => 'suspended',
            'primary_business_type' => 'chess_card',
            'store_types' => json_encode(['general', 'chess_card'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'contact_name' => 'Dora',
            'contact_mobile' => '13900139000',
        ]);
        $this->insertStoreProfile($storeId, [
            'display_name' => 'Detail Store Display',
            'short_name' => 'Detail',
            'province' => 'Zhejiang',
            'city' => 'Hangzhou',
            'district' => 'Binjiang',
            'address_line' => 'Detail Road 100',
            'description' => 'Store description',
            'notice' => 'Store notice',
        ]);
        $this->insertDevice($storeId, 'offline');
        $this->insertBusinessHour($storeId, [
            'business_type' => 'general',
            'weekday' => 1,
            'enabled' => true,
            'start_time' => '09:00:00',
            'end_time' => '22:00:00',
            'cross_day' => false,
        ]);
        $this->insertStatusLog($storeId, 'draft', 'active', 'opened for business', 201);
        $this->insertThirdPartyBinding($storeId, [
            'channel' => 'douyin',
            'binding_status' => 'active',
            'business_type' => 'general',
            'external_store_id' => 'dy-store-1',
        ]);

        $response = $this->getJson('/api/admin/stores/' . $storeId);

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.id', $storeId)
            ->assertJsonPath('data.basic_info.legacy_store_id', 9527)
            ->assertJsonPath('data.basic_info.short_name', 'Detail')
            ->assertJsonPath('data.basic_info.status_text', '已启用')
            ->assertJsonPath('data.open_status_text', '暂停营业')
            ->assertJsonPath('data.device_online_status_text', '离线')
            ->assertJsonPath('data.business_hours.0.business_type', 'general')
            ->assertJsonPath('data.status_logs.0.reason', 'opened for business')
            ->assertJsonPath('data.third_party_binding_summary.total_bindings', 1)
            ->assertJsonPath('data.third_party_binding_summary.active_binding_count', 1)
            ->assertJsonPath('data.third_party_binding_summary.channels.0', 'douyin');
    }

    public function test_admin_can_create_update_and_change_store_status(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Create Franchisee',
            'status' => 'active',
        ]);

        $createResponse = $this->postJson('/api/admin/stores', [
            'legacy_store_id' => 1001,
            'franchisee_id' => $franchiseeId,
            'code' => 'STORE-NEW-01',
            'name' => 'New Store',
            'display_name' => 'New Store Display',
            'short_name' => 'New',
            'status' => 'preparing',
            'open_status' => 'closed',
            'primary_business_type' => 'general',
            'store_types' => ['general', 'table_tennis'],
            'contact_name' => 'Nancy',
            'contact_mobile' => '13700137000',
            'service_phone' => '400-100-1001',
            'province' => 'Shanghai',
            'city' => 'Shanghai',
            'district' => 'Minhang',
            'address_line' => 'Store Road 1',
            'description' => 'First draft store',
            'notice' => 'Please prepare',
            'status_reason' => 'initial create',
            'operator_id' => 11,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.basic_info.name', 'New Store')
            ->assertJsonPath('data.basic_info.status', 'preparing')
            ->assertJsonPath('data.basic_info.display_name', 'New Store Display')
            ->assertJsonPath('data.status_logs.0.reason', 'initial create');

        $storeId = (int) $createResponse->json('data.id');

        $updateResponse = $this->putJson('/api/admin/stores/' . $storeId, [
            'legacy_store_id' => 1001,
            'franchisee_id' => $franchiseeId,
            'code' => 'STORE-NEW-01',
            'name' => 'Updated Store',
            'display_name' => 'Updated Display',
            'status' => 'active',
            'open_status' => 'open',
            'primary_business_type' => 'table_tennis',
            'store_types' => ['table_tennis'],
            'contact_name' => 'Nina',
            'contact_mobile' => '13700137009',
            'service_phone' => '400-100-1009',
            'province' => 'Shanghai',
            'city' => 'Shanghai',
            'district' => 'Xuhui',
            'address_line' => 'Store Road 9',
            'description' => 'Updated store',
            'notice' => 'Open now',
            'status_reason' => 'approved',
            'operator_id' => 12,
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.basic_info.name', 'Updated Store')
            ->assertJsonPath('data.basic_info.primary_business_type', 'table_tennis')
            ->assertJsonPath('data.basic_info.open_status', 'open')
            ->assertJsonPath('data.status_logs.0.to_status', 'active')
            ->assertJsonPath('data.status_logs.0.reason', 'approved');

        $statusResponse = $this->putJson('/api/admin/stores/' . $storeId . '/status', [
            'status' => 'paused',
            'reason' => 'manual pause',
            'operator_id' => 13,
        ]);

        $statusResponse
            ->assertOk()
            ->assertJsonPath('data.store.status', 'paused')
            ->assertJsonPath('data.store.status_text', '已停用')
            ->assertJsonPath('data.status_logs.0.to_status', 'paused')
            ->assertJsonPath('data.status_logs.0.reason', 'manual pause');

        $this->assertDatabaseHas('stores', [
            'id' => $storeId,
            'name' => 'Updated Store',
            'status' => 'paused',
            'open_status' => 'open',
        ]);
        $this->assertDatabaseHas('store_profiles', [
            'store_id' => $storeId,
            'display_name' => 'Updated Display',
            'district' => 'Xuhui',
        ]);
        $this->assertDatabaseHas('store_status_logs', [
            'store_id' => $storeId,
            'to_status' => 'paused',
            'reason' => 'manual pause',
            'operator_id' => 13,
        ]);
    }

    public function test_admin_can_get_and_update_business_hours(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Business Hour Franchisee',
            'status' => 'active',
        ]);
        $storeId = $this->insertStore($franchiseeId, [
            'name' => 'Hours Store',
            'status' => 'active',
        ]);
        $this->insertStoreProfile($storeId, [
            'display_name' => 'Hours Store Display',
            'city' => 'Suzhou',
        ]);

        $defaultResponse = $this->getJson('/api/admin/stores/' . $storeId . '/business-hours');
        $defaultResponse
            ->assertOk()
            ->assertJsonPath('data.0.store_id', $storeId)
            ->assertJsonPath('data.0.business_type', 'general');

        $updateResponse = $this->putJson('/api/admin/stores/' . $storeId . '/business-hours', [
            'business_hours' => [
                [
                    'business_type' => 'general',
                    'weekday' => 1,
                    'enabled' => true,
                    'start_time' => '08:30:00',
                    'end_time' => '22:30:00',
                    'cross_day' => false,
                ],
                [
                    'business_type' => 'chess_card',
                    'weekday' => 5,
                    'enabled' => true,
                    'start_time' => '18:00:00',
                    'end_time' => '02:00:00',
                    'cross_day' => true,
                ],
            ],
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.0.business_type', 'chess_card')
            ->assertJsonPath('data.0.cross_day', true)
            ->assertJsonPath('data.1.business_type', 'general')
            ->assertJsonPath('data.1.start_time', '08:30:00');

        $this->assertDatabaseHas('store_business_hours', [
            'store_id' => $storeId,
            'business_type' => 'general',
            'weekday' => 1,
            'start_time' => '08:30:00',
            'end_time' => '22:30:00',
        ]);
        $this->assertDatabaseHas('store_business_hours', [
            'store_id' => $storeId,
            'business_type' => 'chess_card',
            'weekday' => 5,
            'cross_day' => 1,
        ]);
    }

    public function test_admin_can_get_and_update_group_buying_settings(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Group Buying Franchisee',
            'status' => 'active',
        ]);
        $storeId = $this->insertStore($franchiseeId, [
            'name' => 'Group Buying Store',
            'status' => 'active',
        ]);
        $this->insertStoreProfile($storeId, [
            'display_name' => 'Group Buying Display',
            'meta' => json_encode([
                'group_buying_settings' => [
                    'platform_group_buying' => [
                        'enabled' => true,
                        'sale_status' => 'active',
                        'display_name' => '平台团购默认配置',
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        $this->insertThirdPartyBinding($storeId, [
            'channel' => 'douyin_coupon',
            'binding_status' => 'active',
            'external_store_id' => 'dy-store-001',
        ]);

        $getResponse = $this->getJson('/api/admin/stores/' . $storeId . '/group-buying-settings');

        $getResponse
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.store_id', $storeId)
            ->assertJsonPath('data.platform_group_buying.enabled', true)
            ->assertJsonPath('data.third_party_group_buying.channels.0.channel', 'douyin_coupon');

        $updateResponse = $this->putJson('/api/admin/stores/' . $storeId . '/group-buying-settings', [
            'platform_group_buying' => [
                'enabled' => true,
                'sale_status' => 'active',
                'display_name' => '平台精选团购',
                'product_title' => '2小时聚会套餐',
                'booking_notice' => '仅支持可预约时段核销',
                'applicable_business_types' => ['general', 'chess_card'],
                'support_reservation' => true,
                'support_walk_in' => false,
                'support_renewal' => true,
                'support_refund_sync' => true,
            ],
            'third_party_group_buying' => [
                'enabled' => true,
                'auto_sync_inventory' => true,
                'auto_sync_writeoff' => true,
                'channels' => [
                    [
                        'channel' => 'douyin_coupon',
                        'channel_label' => '抖音团购',
                        'enabled' => true,
                        'binding_status' => 'active',
                        'external_store_id' => 'dy-store-001',
                        'external_product_id' => 'dy-product-001',
                        'external_sku_id' => 'dy-sku-001',
                        'verify_mode' => 'auto',
                        'settlement_mode' => 'channel_direct',
                        'remarks' => '抖音主售卖商品',
                    ],
                    [
                        'channel' => 'meituan_coupon',
                        'channel_label' => '美团团购',
                        'enabled' => false,
                        'binding_status' => 'draft',
                        'external_store_id' => 'mt-store-002',
                        'external_product_id' => 'mt-product-002',
                        'external_sku_id' => 'mt-sku-002',
                        'verify_mode' => 'manual',
                        'settlement_mode' => 'merchant_settlement',
                        'remarks' => '美团预留配置',
                    ],
                ],
            ],
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.platform_group_buying.display_name', '平台精选团购')
            ->assertJsonPath('data.platform_group_buying.support_renewal', true)
            ->assertJsonPath('data.third_party_group_buying.channels.0.external_product_id', 'dy-product-001')
            ->assertJsonPath('data.third_party_group_buying.channels.1.channel', 'meituan_coupon')
            ->assertJsonPath('data.third_party_group_buying.channels.1.verify_mode', 'manual');

        $profileMeta = DB::table('store_profiles')->where('store_id', $storeId)->value('meta');
        $decoded = json_decode((string) $profileMeta, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('平台精选团购', $decoded['group_buying_settings']['platform_group_buying']['display_name']);
        $this->assertSame('dy-product-001', $decoded['group_buying_settings']['third_party_group_buying']['channels'][0]['external_product_id']);
    }

    public function test_admin_can_get_store_360_overview(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Overview Franchisee',
            'status' => 'active',
        ]);
        $storeId = $this->insertStore($franchiseeId, [
            'name' => 'Overview Store',
            'status' => 'active',
            'open_status' => 'open',
        ]);
        $this->insertStoreProfile($storeId, [
            'display_name' => 'Overview Display',
            'city' => 'Shanghai',
            'district' => 'Pudong',
            'address_line' => 'Overview Road 18',
        ]);

        $roomTypeId = $this->insertRoomType($storeId);
        $idleRoomId = $this->insertRoom($storeId, $roomTypeId, [
            'name' => 'Idle Room',
            'code' => 'ROOM-IDLE',
            'enabled_flag' => 1,
        ]);
        $inUseRoomId = $this->insertRoom($storeId, $roomTypeId, [
            'name' => 'Busy Room',
            'code' => 'ROOM-BUSY',
            'enabled_flag' => 1,
        ]);
        $waitCleanRoomId = $this->insertRoom($storeId, $roomTypeId, [
            'name' => 'Wait Clean Room',
            'code' => 'ROOM-CLEAN',
            'enabled_flag' => 1,
        ]);

        $this->insertRoomProjection($idleRoomId, $storeId, 'IDLE');
        $this->insertRoomProjection($inUseRoomId, $storeId, 'IN_USE', 9001);
        $this->insertRoomProjection($waitCleanRoomId, $storeId, 'WAIT_CLEAN');

        $onlineDeviceId = $this->insertDevice($storeId, 'online');
        $offlineDeviceId = $this->insertDevice($storeId, 'offline');
        $this->insertDeviceBind($onlineDeviceId, $storeId, $idleRoomId);
        $this->insertDeviceBind($offlineDeviceId, $storeId, $inUseRoomId);

        $this->insertOrder($storeId, $inUseRoomId, [
            'order_no' => 'ORDER-OVERVIEW-001',
            'final_amount' => 128.50,
        ]);
        $this->insertOrder($storeId, $idleRoomId, [
            'order_no' => 'ORDER-OVERVIEW-002',
            'final_amount' => 56.00,
        ]);

        $response = $this->getJson('/api/admin/stores/' . $storeId . '/overview-360');

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.store_summary.id', $storeId)
            ->assertJsonPath('data.room_overview.total_rooms', 3)
            ->assertJsonPath('data.room_overview.in_use_rooms', 1)
            ->assertJsonPath('data.room_overview.wait_clean_rooms', 1)
            ->assertJsonPath('data.device_overview.total_devices', 2)
            ->assertJsonPath('data.device_overview.offline_devices', 1)
            ->assertJsonPath('data.seven_day_metrics.order_count', 2)
            ->assertJsonPath('data.seven_day_metrics.revenue_amount', '184.50')
            ->assertJsonPath('data.seven_day_metrics.is_placeholder', true)
            ->assertJsonPath('data.exception_overview.offline_devices.count', 1)
            ->assertJsonPath('data.exception_overview.offline_devices.is_placeholder', false)
            ->assertJsonPath('data.exception_overview.exception_orders.is_placeholder', true)
            ->assertJsonPath('data.jump_links.rooms', '/rooms?store_id=' . $storeId)
            ->assertJsonPath('data.jump_links.devices', '/devices?store_id=' . $storeId)
            ->assertJsonPath('data.jump_links.prices', '/finance?store_id=' . $storeId);
    }

    public function test_store_not_found_returns_uniform_error_code(): void
    {
        $response = $this->getJson('/api/admin/stores/999999');

        $response
            ->assertNotFound()
            ->assertJsonPath('code', 270404);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertFranchisee(array $overrides): int
    {
        return (int) DB::table('franchisees')->insertGetId(array_merge([
            'legacy_com_id' => null,
            'name' => 'Default Franchisee',
            'status' => 'draft',
            'parent_franchisee_id' => null,
            'contact_name' => null,
            'contact_mobile' => null,
            'settlement_subject_name' => null,
            'remarks' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertStore(int $franchiseeId, array $overrides = []): int
    {
        return (int) DB::table('stores')->insertGetId(array_merge([
            'legacy_store_id' => null,
            'franchisee_id' => $franchiseeId,
            'code' => 'STORE-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            'name' => 'Default Store',
            'status' => 'draft',
            'open_status' => 'closed',
            'primary_business_type' => 'general',
            'store_types' => json_encode(['general'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'contact_name' => null,
            'contact_mobile' => null,
            'geo_lat' => null,
            'geo_lng' => null,
            'published_at' => null,
            'renewed_at' => null,
            'expired_at' => null,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertStoreProfile(int $storeId, array $overrides = []): void
    {
        DB::table('store_profiles')->insert(array_merge([
            'store_id' => $storeId,
            'display_name' => 'Default Display',
            'short_name' => null,
            'service_phone' => null,
            'province' => null,
            'city' => null,
            'district' => null,
            'address_line' => null,
            'description' => null,
            'notice' => null,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }

    private function insertDevice(int $storeId, string $onlineStatus): int
    {
        return (int) DB::table('devices')->insertGetId([
            'device_no' => 'DEV-' . strtoupper(substr(md5($storeId . $onlineStatus . microtime(true)), 0, 8)),
            'store_id' => $storeId,
            'device_protocol_id' => null,
            'name' => 'Store Device',
            'device_kind' => 'room_device',
            'device_type' => 'access_control',
            'device_type_code' => 'door_lock',
            'status' => 'active',
            'online_status' => $onlineStatus,
            'gateway_type_code' => 'none',
            'protocol_profile_code' => 'none',
            'gateway_id' => null,
            'gateway_device_id' => null,
            'serial_no' => null,
            'external_device_id' => null,
            'metadata' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertRoomType(int $storeId): int
    {
        return (int) DB::table('room_types')->insertGetId([
            'legacy_room_type_id' => null,
            'store_id' => $storeId,
            'name' => 'Standard Room',
            'code' => 'TYPE-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            'business_type' => 'general',
            'size_type' => 'standard',
            'description' => null,
            'sort' => 1,
            'enabled_flag' => 1,
            'display_meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertRoom(int $storeId, int $roomTypeId, array $overrides = []): int
    {
        return (int) DB::table('rooms')->insertGetId(array_merge([
            'legacy_carport_id' => null,
            'store_id' => $storeId,
            'room_type_id' => $roomTypeId,
            'name' => 'Default Room',
            'code' => 'ROOM-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            'capacity' => 4,
            'status' => 'published',
            'sort' => 1,
            'enabled_flag' => 1,
            'display_meta' => null,
            'decision_meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }

    private function insertRoomProjection(int $roomId, int $storeId, string $state, ?int $currentOrderId = null): void
    {
        DB::table('room_status_projections')->insert([
            'room_id' => $roomId,
            'store_id' => $storeId,
            'current_state' => $state,
            'current_order_id' => $currentOrderId,
            'state_version' => 1,
            'last_action' => 'test_seed',
            'source' => 'test',
            'last_operator_type' => 'test',
            'last_operator_id' => 1,
            'last_changed_at' => now(),
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertDeviceBind(int $deviceId, int $storeId, int $roomId): void
    {
        DB::table('device_binds')->insert([
            'device_id' => $deviceId,
            'binding_type' => 'room',
            'store_id' => $storeId,
            'room_id' => $roomId,
            'public_area_code' => null,
            'active_flag' => 1,
            'bound_at' => now(),
            'unbound_at' => null,
            'metadata' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertOrder(int $storeId, int $roomId, array $overrides = []): void
    {
        DB::table('orders')->insert(array_merge([
            'order_no' => 'ORDER-' . strtoupper(substr(md5((string) microtime(true)), 0, 8)),
            'order_type' => 'booking',
            'status' => 'completed',
            'member_id' => null,
            'merchant_id' => null,
            'store_id' => $storeId,
            'room_id' => $roomId,
            'booking_lock_no' => null,
            'reservation_no' => null,
            'source_no' => null,
            'source_channel' => null,
            'idempotency_key' => null,
            'original_amount' => 0,
            'final_amount' => 0,
            'ordered_at' => now(),
            'paid_at' => now(),
            'completed_at' => now(),
            'legacy_source_table' => null,
            'legacy_source_id' => null,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertBusinessHour(int $storeId, array $overrides): void
    {
        DB::table('store_business_hours')->insert(array_merge([
            'store_id' => $storeId,
            'business_type' => 'general',
            'weekday' => null,
            'enabled' => true,
            'start_time' => '09:00:00',
            'end_time' => '23:00:00',
            'cross_day' => false,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }

    private function insertStatusLog(int $storeId, string $fromStatus, string $toStatus, string $reason, int $operatorId): void
    {
        DB::table('store_status_logs')->insert([
            'store_id' => $storeId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'operator_id' => $operatorId,
            'operator_type' => 'admin',
            'legacy_status_code' => null,
            'occurred_at' => now(),
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertThirdPartyBinding(int $storeId, array $overrides = []): void
    {
        DB::table('store_third_party_bindings')->insert(array_merge([
            'store_id' => $storeId,
            'channel' => 'meituan',
            'business_type' => 'general',
            'binding_status' => 'draft',
            'external_store_id' => null,
            'external_shop_id' => null,
            'external_org_id' => null,
            'payload' => null,
            'bound_at' => null,
            'unbound_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }
}
