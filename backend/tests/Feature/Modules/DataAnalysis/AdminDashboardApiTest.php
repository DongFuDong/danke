<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\DataAnalysis;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2030-06-10 12:00:00');

        Artisan::call('db:wipe', ['--force' => true]);
        Artisan::call('migrate', [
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
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/payment',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/refund',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/settlement',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/device',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/data_analysis',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_endpoints_return_zero_friendly_empty_state(): void
    {
        $overview = $this->withAdminToken()->getJson('/api/admin/dashboard/overview');
        $overview
            ->assertOk()
            ->assertJsonPath('data.summary.today_order_count', 0)
            ->assertJsonPath('data.summary.today_revenue_amount', '0.00')
            ->assertJsonPath('data.summary.today_refund_amount', '0.00')
            ->assertJsonPath('data.summary.in_use_room_count', 0)
            ->assertJsonPath('data.summary.idle_room_count', 0)
            ->assertJsonPath('data.summary.wait_clean_room_count', 0)
            ->assertJsonPath('data.summary.device_online_rate', '0.00')
            ->assertJsonPath('data.summary.exception_order_count', 0)
            ->assertJsonPath('data.summary.pending_withdraw_count', 0)
            ->assertJsonPath('data.summary.pending_refund_count', 0);

        $revenueTrend = $this->withAdminToken()->getJson('/api/admin/dashboard/revenue-trend?days=3');
        $revenueTrend
            ->assertOk()
            ->assertJsonCount(3, 'data.series')
            ->assertJsonPath('data.series.0.payment_amount', '0.00')
            ->assertJsonPath('data.series.0.refund_amount', '0.00')
            ->assertJsonPath('data.series.0.net_amount', '0.00');

        $orderTrend = $this->withAdminToken()->getJson('/api/admin/dashboard/order-trend?days=3');
        $orderTrend
            ->assertOk()
            ->assertJsonCount(3, 'data.series')
            ->assertJsonPath('data.series.0.created_orders', 0)
            ->assertJsonPath('data.series.0.paid_orders', 0)
            ->assertJsonPath('data.series.0.exception_orders', 0);

        $alerts = $this->withAdminToken()->getJson('/api/admin/dashboard/alerts');
        $alerts
            ->assertOk()
            ->assertJsonPath('data.summary.total_alert_count', 0)
            ->assertJsonCount(4, 'data.items')
            ->assertJsonPath('data.items.0.count', 0)
            ->assertJsonPath('data.items.1.count', 0)
            ->assertJsonPath('data.items.2.count', 0)
            ->assertJsonPath('data.items.3.count', 0);
    }

    public function test_dashboard_overview_and_alerts_aggregate_live_data_for_homepage(): void
    {
        $this->seedDashboardFixtures();

        $response = $this->withAdminToken()->getJson('/api/admin/dashboard/overview');

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.today_order_count', 2)
            ->assertJsonPath('data.summary.today_revenue_amount', '88.00')
            ->assertJsonPath('data.summary.today_refund_amount', '12.00')
            ->assertJsonPath('data.summary.in_use_room_count', 1)
            ->assertJsonPath('data.summary.idle_room_count', 1)
            ->assertJsonPath('data.summary.wait_clean_room_count', 1)
            ->assertJsonPath('data.summary.device_online_rate', '66.67')
            ->assertJsonPath('data.summary.exception_order_count', 1)
            ->assertJsonPath('data.summary.pending_withdraw_count', 2)
            ->assertJsonPath('data.summary.pending_refund_count', 2);

        $alerts = $this->withAdminToken()->getJson('/api/admin/dashboard/alerts');
        $alerts
            ->assertOk()
            ->assertJsonPath('data.summary.total_alert_count', 5)
            ->assertJsonPath('data.summary.active_alert_types', 4)
            ->assertJsonPath('data.items.0.code', 'exception_orders')
            ->assertJsonPath('data.items.0.count', 1)
            ->assertJsonPath('data.items.1.code', 'offline_devices')
            ->assertJsonPath('data.items.1.count', 1)
            ->assertJsonPath('data.items.2.code', 'pending_review_withdrawals')
            ->assertJsonPath('data.items.2.count', 1)
            ->assertJsonPath('data.items.3.code', 'pending_refunds')
            ->assertJsonPath('data.items.3.count', 2);
    }

    public function test_dashboard_trend_endpoints_return_chart_ready_series(): void
    {
        $this->seedDashboardFixtures();
        Artisan::call('reports:generate-daily', ['--date' => '2030-06-09']);
        Artisan::call('reports:generate-daily', ['--date' => '2030-06-10']);

        $revenueTrend = $this->withAdminToken()->getJson('/api/admin/dashboard/revenue-trend?days=3');
        $revenueTrend
            ->assertOk()
            ->assertJsonPath('data.scope.days', 3)
            ->assertJsonCount(3, 'data.series')
            ->assertJsonPath('data.series.1.date', '2030-06-09')
            ->assertJsonPath('data.series.1.payment_amount', '50.00')
            ->assertJsonPath('data.series.1.refund_amount', '0.00')
            ->assertJsonPath('data.series.1.net_amount', '50.00')
            ->assertJsonPath('data.series.2.date', '2030-06-10')
            ->assertJsonPath('data.series.2.payment_amount', '88.00')
            ->assertJsonPath('data.series.2.refund_amount', '12.00')
            ->assertJsonPath('data.series.2.net_amount', '76.00');

        $orderTrend = $this->withAdminToken()->getJson('/api/admin/dashboard/order-trend?days=3');
        $orderTrend
            ->assertOk()
            ->assertJsonPath('data.scope.days', 3)
            ->assertJsonCount(3, 'data.series')
            ->assertJsonPath('data.series.1.date', '2030-06-09')
            ->assertJsonPath('data.series.1.created_orders', 1)
            ->assertJsonPath('data.series.1.paid_orders', 1)
            ->assertJsonPath('data.series.1.exception_orders', 0)
            ->assertJsonPath('data.series.2.date', '2030-06-10')
            ->assertJsonPath('data.series.2.created_orders', 2)
            ->assertJsonPath('data.series.2.paid_orders', 1)
            ->assertJsonPath('data.series.2.exception_orders', 1);
    }

    private function seedDashboardFixtures(): void
    {
        DB::table('room_types')->insert([
            [
                'id' => 11,
                'store_id' => 1,
                'name' => 'Type A',
                'code' => 'type-a',
                'business_type' => 'general',
                'size_type' => 'small',
                'enabled_flag' => 1,
                'sort' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('rooms')->insert([
            [
                'id' => 101,
                'store_id' => 1,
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
            [
                'id' => 102,
                'store_id' => 1,
                'room_type_id' => 11,
                'name' => 'Room B',
                'code' => 'ROOM-B',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 2,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 103,
                'store_id' => 1,
                'room_type_id' => 11,
                'name' => 'Room C',
                'code' => 'ROOM-C',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 3,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('room_status_projections')->insert([
            [
                'room_id' => 101,
                'store_id' => 1,
                'current_state' => 'IN_USE',
                'current_order_id' => 1,
                'state_version' => 1,
                'last_action' => 'room_use_started',
                'source' => 'test',
                'last_changed_at' => '2030-06-10 10:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'room_id' => 102,
                'store_id' => 1,
                'current_state' => 'WAIT_CLEAN',
                'current_order_id' => 2,
                'state_version' => 1,
                'last_action' => 'room_use_finished',
                'source' => 'test',
                'last_changed_at' => '2030-06-10 11:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('devices')->insert([
            [
                'id' => 201,
                'device_no' => 'DEV-001',
                'store_id' => 1,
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
            [
                'id' => 202,
                'device_no' => 'DEV-002',
                'store_id' => 1,
                'name' => 'Door 2',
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
            [
                'id' => 203,
                'device_no' => 'DEV-003',
                'store_id' => 1,
                'name' => 'Door 3',
                'device_kind' => 'room_device',
                'device_type' => 'access_control',
                'device_type_code' => 'door_lock',
                'status' => 'active',
                'online_status' => 'offline',
                'gateway_type_code' => 'mqtt',
                'protocol_profile_code' => 'standard',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('orders')->insert([
            [
                'id' => 1,
                'order_no' => 'ORD-TODAY-001',
                'order_type' => 'booking_room',
                'status' => 'COMPLETED',
                'store_id' => 1,
                'room_id' => 101,
                'original_amount' => '88.00',
                'final_amount' => '88.00',
                'ordered_at' => '2030-06-10 09:00:00',
                'paid_at' => '2030-06-10 09:05:00',
                'completed_at' => '2030-06-10 11:30:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'order_no' => 'ORD-TODAY-002',
                'order_type' => 'booking_room',
                'status' => 'EXCEPTION',
                'store_id' => 1,
                'room_id' => 102,
                'original_amount' => '66.00',
                'final_amount' => '66.00',
                'ordered_at' => '2030-06-10 10:00:00',
                'paid_at' => null,
                'completed_at' => null,
                'created_at' => now(),
                'updated_at' => '2030-06-10 10:30:00',
            ],
            [
                'id' => 3,
                'order_no' => 'ORD-YESTERDAY-001',
                'order_type' => 'booking_room',
                'status' => 'WAIT_USE',
                'store_id' => 1,
                'room_id' => 103,
                'original_amount' => '50.00',
                'final_amount' => '50.00',
                'ordered_at' => '2030-06-09 18:00:00',
                'paid_at' => '2030-06-09 18:05:00',
                'completed_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('payment_transactions')->insert([
            [
                'payment_transaction_no' => 'PTX-TODAY-001',
                'payment_order_no' => 'PORD-TODAY-001',
                'order_no' => 'ORD-TODAY-001',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => '88.00',
                'confirmed_amount' => '88.00',
                'summary_amount' => '88.00',
                'paid_at' => '2030-06-10 09:05:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_transaction_no' => 'PTX-YESTERDAY-001',
                'payment_order_no' => 'PORD-YESTERDAY-001',
                'order_no' => 'ORD-YESTERDAY-001',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => '50.00',
                'confirmed_amount' => '50.00',
                'summary_amount' => '50.00',
                'paid_at' => '2030-06-09 18:05:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('refund_transactions')->insert([
            [
                'refund_transaction_no' => 'RTX-TODAY-001',
                'refund_no' => 'RNO-TODAY-001',
                'order_no' => 'ORD-TODAY-001',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => '12.00',
                'confirmed_amount' => '12.00',
                'summary_amount' => '12.00',
                'reason' => 'user_cancel',
                'refunded_at' => '2030-06-10 11:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('refund_orders')->insert([
            [
                'refund_no' => 'RF-001',
                'business_order_no' => 'ORD-TODAY-002',
                'business_type' => 'order',
                'status' => 'pending_review',
                'channel_type' => 'wechat',
                'requested_amount' => '20.00',
                'approved_amount' => '0.00',
                'succeeded_amount' => '0.00',
                'currency' => 'CNY',
                'needs_manual_compensation' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'refund_no' => 'RF-002',
                'business_order_no' => 'ORD-YESTERDAY-001',
                'business_type' => 'order',
                'status' => 'processing',
                'channel_type' => 'wechat',
                'requested_amount' => '10.00',
                'approved_amount' => '10.00',
                'succeeded_amount' => '0.00',
                'currency' => 'CNY',
                'needs_manual_compensation' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'refund_no' => 'RF-003',
                'business_order_no' => 'ORD-TODAY-001',
                'business_type' => 'order',
                'status' => 'succeeded',
                'channel_type' => 'wechat',
                'requested_amount' => '12.00',
                'approved_amount' => '12.00',
                'succeeded_amount' => '12.00',
                'currency' => 'CNY',
                'needs_manual_compensation' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('withdraw_requests')->insert([
            [
                'request_no' => 'WD-001',
                'franchisee_id' => 1,
                'wallet_id' => 1,
                'wallet_type' => 'settlement',
                'amount' => '100.00',
                'fee_amount' => '2.00',
                'net_amount' => '98.00',
                'status' => 'pending_review',
                'requested_at' => '2030-06-10 08:00:00',
                'approved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'request_no' => 'WD-002',
                'franchisee_id' => 1,
                'wallet_id' => 1,
                'wallet_type' => 'settlement',
                'amount' => '50.00',
                'fee_amount' => '1.00',
                'net_amount' => '49.00',
                'status' => 'approved',
                'requested_at' => '2030-06-10 07:00:00',
                'approved_at' => '2030-06-10 07:30:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'request_no' => 'WD-003',
                'franchisee_id' => 1,
                'wallet_id' => 1,
                'wallet_type' => 'settlement',
                'amount' => '30.00',
                'fee_amount' => '1.00',
                'net_amount' => '29.00',
                'status' => 'paid',
                'requested_at' => '2030-06-08 08:00:00',
                'approved_at' => '2030-06-08 08:30:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
