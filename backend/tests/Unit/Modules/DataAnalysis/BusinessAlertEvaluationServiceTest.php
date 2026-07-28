<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\DataAnalysis;

use App\Modules\DataAnalysis\Application\Services\BusinessAlertEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessAlertEvaluationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2030-06-11 12:00:00');

        Artisan::call('db:wipe', ['--force' => true]);
        foreach ([
            'database/migrations/franchisee',
            'database/migrations/store',
            'database/migrations/room',
            'database/migrations/order',
            'database/migrations/payment',
            'database/migrations/refund',
            'database/migrations/device',
            'database/migrations/data_analysis',
        ] as $path) {
            Artisan::call('migrate', [
                '--path' => $path,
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

    public function test_business_alerts_cover_three_rules_and_lifecycle_transitions(): void
    {
        $this->seedAlertFixtures();

        /** @var BusinessAlertEvaluationService $service */
        $service = $this->app->make(BusinessAlertEvaluationService::class);

        $firstRun = $service->evaluate([
            'date' => '2030-06-10',
            'store_id' => 1,
        ]);

        self::assertSame(3, $firstRun['triggered_count']);
        self::assertSame(0, $firstRun['recovered_count']);
        self::assertSame(3, DB::table('business_alerts')->count());

        DB::table('business_alerts')
            ->where('rule_code', 'revenue_drop_anomaly')
            ->update(['status' => 'ignored']);

        $secondRun = $service->evaluate([
            'date' => '2030-06-10',
            'store_id' => 1,
        ]);
        self::assertSame(3, $secondRun['triggered_count']);
        self::assertSame(
            'ignored',
            DB::table('business_alerts')
                ->where('rule_code', 'revenue_drop_anomaly')
                ->value('status')
        );

        DB::table('daily_reports')
            ->where('stat_date', '2030-06-10')
            ->where('scope_type', 'store')
            ->where('scope_id', 1)
            ->update([
                'revenue_amount' => 220,
                'refund_amount' => 0,
                'net_revenue_amount' => 220,
                'room_utilization_rate' => 0.20,
                'device_online_rate' => 1.00,
            ]);
        DB::table('devices')->where('store_id', 1)->update(['online_status' => 'online']);
        DB::table('order_items')->insert([
            'order_no' => 'ORD-ROOM-UTIL-001',
            'item_type' => 'room_booking',
            'resource_id' => 501,
            'resource_name' => 'Room A1',
            'room_id' => 101,
            'start_at' => '2030-06-10 08:00:00',
            'end_at' => '2030-06-10 10:30:00',
            'quantity' => 1,
            'unit_price' => 50,
            'line_amount' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $thirdRun = $service->evaluate([
            'date' => '2030-06-10',
            'store_id' => 1,
        ]);

        self::assertSame(0, $thirdRun['triggered_count']);
        self::assertSame(3, $thirdRun['recovered_count']);
        self::assertSame(
            3,
            DB::table('business_alerts')->where('status', 'recovered')->count()
        );
    }

    private function seedAlertFixtures(): void
    {
        DB::table('franchisees')->insert([
            'id' => 1,
            'legacy_com_id' => 1,
            'name' => 'Franchisee A',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('stores')->insert([
            'id' => 1,
            'legacy_store_id' => 1,
            'franchisee_id' => 1,
            'name' => 'Store A',
            'status' => 'active',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('room_types')->insert([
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
        ]);

        DB::table('rooms')->insert([
            'id' => 101,
            'store_id' => 1,
            'room_type_id' => 11,
            'name' => 'Room A1',
            'code' => 'ROOM-A1',
            'capacity' => 4,
            'status' => 'published',
            'enabled_flag' => 1,
            'sort' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('devices')->insert([
            [
                'id' => 201,
                'device_no' => 'DEV-A1',
                'store_id' => 1,
                'name' => 'Door A1',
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
                'device_no' => 'DEV-A2',
                'store_id' => 1,
                'name' => 'Door A2',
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

        DB::table('device_alert_work_items')->insert([
            'device_alert_id' => 1,
            'device_id' => 202,
            'store_id' => 1,
            'room_id' => 101,
            'alert_code' => 'offline',
            'alert_level' => 'critical',
            'status' => 'pending',
            'summary' => 'Door A2 offline',
            'last_seen_at' => '2030-06-10 10:05:00',
            'payload_json' => json_encode([], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([200, 210, 190, 205] as $offset => $revenueAmount) {
            DB::table('daily_reports')->insert([
                'stat_date' => CarbonImmutable::parse('2030-06-10')->subDays(4 - $offset)->format('Y-m-d'),
                'scope_type' => 'store',
                'scope_id' => 1,
                'order_count' => 5,
                'paid_order_count' => 5,
                'refund_count' => 0,
                'revenue_amount' => $revenueAmount,
                'refund_amount' => 0,
                'net_revenue_amount' => $revenueAmount,
                'room_utilization_rate' => 0.50,
                'device_online_rate' => 1.00,
                'generated_at' => now(),
                'payload_json' => json_encode([], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('daily_reports')->insert([
            'stat_date' => '2030-06-10',
            'scope_type' => 'store',
            'scope_id' => 1,
            'order_count' => 2,
            'paid_order_count' => 1,
            'refund_count' => 1,
            'revenue_amount' => 50,
            'refund_amount' => 10,
            'net_revenue_amount' => 40,
            'room_utilization_rate' => 0.05,
            'device_online_rate' => 0.80,
            'generated_at' => now(),
            'payload_json' => json_encode([], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
