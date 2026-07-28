<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\DataAnalysis;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminAnalysisOverviewApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2030-06-10 12:00:00');

        Artisan::call('db:wipe', ['--force' => true]);
        foreach (['franchisee', 'store', 'room', 'order', 'payment', 'refund', 'device', 'reservation', 'data_analysis'] as $path) {
            Artisan::call('migrate', [
                '--path' => 'database/migrations/'.$path,
                '--realpath' => false,
                '--force' => true,
            ]);
        }
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_analysis_overview_returns_expected_operational_sections(): void
    {
        $this->seedAnalyticsFixtures();
        Artisan::call('reports:generate-daily', ['--date' => '2030-06-10']);

        $response = $this->withAdminToken()->getJson('/api/admin/analysis/overview?stat_date=2030-06-10&days=7');

        $response
            ->assertOk()
            ->assertJsonPath('data.scope.stat_date', '2030-06-10')
            ->assertJsonPath('data.scope.days', 7)
            ->assertJsonPath('data.refund_rate.refund_order_count', 1)
            ->assertJsonPath('data.reservation_conversion.reservation_count', 2)
            ->assertJsonPath('data.reservation_conversion.converted_count', 1)
            ->assertJsonPath('data.payment_channel_mix.items.0.key', 'wechat')
            ->assertJsonPath('data.metric_glossary.0.key', 'revenue_amount');

        $this->assertCount(1, $response->json('data.store_revenue_ranking.items'));
    }

    public function test_analysis_overview_supports_store_scope(): void
    {
        $this->seedAnalyticsFixtures();
        Artisan::call('reports:generate-daily', ['--date' => '2030-06-10']);

        $response = $this->withAdminToken()->getJson('/api/admin/analysis/overview?stat_date=2030-06-10&days=7&store_id=101');

        $response
            ->assertOk()
            ->assertJsonPath('data.scope.store_id', 101)
            ->assertJsonPath('data.store_revenue_ranking.items.0.store_id', 101)
            ->assertJsonPath('data.reservation_conversion.reservation_count', 1)
            ->assertJsonPath('data.reservation_conversion.converted_count', 1);
    }

    private function seedAnalyticsFixtures(): void
    {
        DB::table('franchisees')->insert([
            'id' => 1,
            'name' => 'Alpha Franchisee',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('stores')->insert([
            [
                'id' => 101,
                'franchisee_id' => 1,
                'name' => 'Store A',
                'status' => 'active',
                'open_status' => 'open',
                'primary_business_type' => 'general',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('room_types')->insert([
            'id' => 11,
            'store_id' => 101,
            'name' => 'Type A',
            'code' => 'type-a',
            'business_type' => 'general',
            'size_type' => 'small',
            'enabled_flag' => 1,
            'sort' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rooms')->insert([
            [
                'id' => 201,
                'store_id' => 101,
                'room_type_id' => 11,
                'name' => 'Room A',
                'code' => 'ROOM-A',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 1,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('room_status_projections')->insert([
            'room_id' => 201,
            'store_id' => 101,
            'current_state' => 'IN_USE',
            'current_order_id' => 1,
            'state_version' => 1,
            'last_action' => 'room_use_started',
            'source' => 'test',
            'last_changed_at' => '2030-06-10 10:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('devices')->insert([
            [
                'id' => 301,
                'device_no' => 'DEV-001',
                'store_id' => 101,
                'name' => 'Door 1',
                'device_kind' => 'room_device',
                'device_type' => 'access_control',
                'device_type_code' => 'door_lock',
                'status' => 'active',
                'online_status' => 'online',
                'gateway_type_code' => 'mqtt',
                'protocol_profile_code' => 'standard',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('orders')->insert([
            [
                'id' => 1,
                'order_no' => 'ORD-001',
                'order_type' => 'booking_room',
                'status' => 'COMPLETED',
                'store_id' => 101,
                'room_id' => 201,
                'original_amount' => '88.00',
                'final_amount' => '88.00',
                'ordered_at' => '2030-06-10 09:00:00',
                'paid_at' => '2030-06-10 09:05:00',
                'completed_at' => '2030-06-10 11:30:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('payment_transactions')->insert([
            'payment_transaction_no' => 'PTX-001',
            'payment_order_no' => 'PORD-001',
            'order_no' => 'ORD-001',
            'channel_code' => 'wechat',
            'status' => 'SUCCEEDED',
            'requested_amount' => '88.00',
            'confirmed_amount' => '88.00',
            'summary_amount' => '88.00',
            'paid_at' => '2030-06-10 09:05:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('refund_transactions')->insert([
            'refund_transaction_no' => 'RTX-001',
            'refund_no' => 'RNO-001',
            'order_no' => 'ORD-001',
            'channel_code' => 'wechat',
            'status' => 'SUCCEEDED',
            'requested_amount' => '12.00',
            'confirmed_amount' => '12.00',
            'summary_amount' => '12.00',
            'reason' => 'user_cancel',
            'refunded_at' => '2030-06-10 11:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('reservations')->insert([
            [
                'reservation_no' => 'RSV-001',
                'store_id' => 101,
                'room_id' => 201,
                'status' => 'converted',
                'start_at' => '2030-06-10 12:00:00',
                'end_at' => '2030-06-10 14:00:00',
                'converted_at' => '2030-06-10 09:10:00',
                'created_at' => '2030-06-10 08:50:00',
                'updated_at' => now(),
            ],
            [
                'reservation_no' => 'RSV-002',
                'store_id' => 101,
                'room_id' => 201,
                'status' => 'pending_payment',
                'start_at' => '2030-06-10 15:00:00',
                'end_at' => '2030-06-10 17:00:00',
                'converted_at' => null,
                'created_at' => '2030-06-10 10:10:00',
                'updated_at' => now(),
            ],
        ]);
    }
}
