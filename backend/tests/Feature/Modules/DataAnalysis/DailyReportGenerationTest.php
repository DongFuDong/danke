<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\DataAnalysis;

use App\Modules\DataAnalysis\Application\Services\DailyRankingQueryService;
use App\Modules\DataAnalysis\Application\Services\DailyReportGenerationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyReportGenerationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2030-06-10 12:00:00');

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

    public function test_daily_report_generation_writes_summary_rows_and_ranking_details(): void
    {
        $this->seedReportFixtures();

        /** @var DailyReportGenerationService $service */
        $service = $this->app->make(DailyReportGenerationService::class);
        $result = $service->generate(['date' => '2030-06-09']);

        self::assertSame(['2030-06-09'], $result['generated_dates']);
        self::assertSame(4, $result['reports_written']);
        self::assertSame(25, $result['detail_rows_written']);

        $platform = DB::table('daily_reports')
            ->where('stat_date', '2030-06-09')
            ->where('scope_type', 'platform')
            ->where('scope_id', 0)
            ->first();
        self::assertNotNull($platform);
        self::assertSame(2, (int) $platform->order_count);
        self::assertSame(1, (int) $platform->paid_order_count);
        self::assertSame(1, (int) $platform->refund_count);
        self::assertSame('100.00', number_format((float) $platform->revenue_amount, 2, '.', ''));
        self::assertSame('20.00', number_format((float) $platform->refund_amount, 2, '.', ''));
        self::assertSame('80.00', number_format((float) $platform->net_revenue_amount, 2, '.', ''));
        self::assertSame('0.0417', number_format((float) $platform->room_utilization_rate, 4, '.', ''));
        self::assertSame('0.5000', number_format((float) $platform->device_online_rate, 4, '.', ''));

        $store = DB::table('daily_reports')
            ->where('stat_date', '2030-06-09')
            ->where('scope_type', 'store')
            ->where('scope_id', 1)
            ->first();
        self::assertNotNull($store);
        self::assertSame(1, (int) $store->order_count);
        self::assertSame('40.00', number_format((float) $store->revenue_amount, 2, '.', ''));

        $detailCount = DB::table('report_daily_details')
            ->where('stat_date', '2030-06-09')
            ->count();
        self::assertSame(25, $detailCount);

        /** @var DailyRankingQueryService $rankingService */
        $rankingService = $this->app->make(DailyRankingQueryService::class);
        $storeRanking = $rankingService->listStoreRanking(CarbonImmutable::parse('2030-06-09'));
        self::assertCount(2, $storeRanking);
        self::assertSame('Store B', $storeRanking[0]['subject_name']);
        self::assertSame(60.0, $storeRanking[0]['metric_value']);

        $franchiseeRanking = $rankingService->listFranchiseeRanking(CarbonImmutable::parse('2030-06-09'));
        self::assertCount(1, $franchiseeRanking);
        self::assertSame('Franchisee A', $franchiseeRanking[0]['subject_name']);
        self::assertSame(100.0, $franchiseeRanking[0]['metric_value']);
    }

    public function test_daily_report_generation_is_idempotent_for_same_date(): void
    {
        $this->seedReportFixtures();

        /** @var DailyReportGenerationService $service */
        $service = $this->app->make(DailyReportGenerationService::class);
        $service->generate(['date' => '2030-06-09']);
        $firstReports = DB::table('daily_reports')->count();
        $firstDetails = DB::table('report_daily_details')->count();

        DB::table('orders')
            ->where('order_no', 'ORD-STORE-B-PAID')
            ->update(['final_amount' => '88.00']);

        $service->generate(['date' => '2030-06-09']);

        self::assertSame($firstReports, DB::table('daily_reports')->count());
        self::assertSame($firstDetails, DB::table('report_daily_details')->count());

        $platform = DB::table('daily_reports')
            ->where('stat_date', '2030-06-09')
            ->where('scope_type', 'platform')
            ->where('scope_id', 0)
            ->first();
        self::assertNotNull($platform);
        self::assertSame('100.00', number_format((float) $platform->revenue_amount, 2, '.', ''));
    }

    public function test_daily_report_command_supports_range_backfill(): void
    {
        $this->seedReportFixtures();

        $exitCode = Artisan::call('reports:generate-daily', [
            '--from' => '2030-06-08',
            '--to' => '2030-06-09',
            '--json' => true,
        ]);

        self::assertSame(0, $exitCode);
        $output = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['2030-06-08', '2030-06-09'], $output['generated_dates']);
        self::assertSame(2, $output['date_count']);
        self::assertSame(8, DB::table('daily_reports')->count());
    }

    public function test_daily_report_generation_handles_empty_data(): void
    {
        /** @var DailyReportGenerationService $service */
        $service = $this->app->make(DailyReportGenerationService::class);
        $result = $service->generate(['date' => '2030-06-09']);

        self::assertSame(1, $result['reports_written']);
        self::assertSame(0, $result['detail_rows_written']);

        $platform = DB::table('daily_reports')
            ->where('stat_date', '2030-06-09')
            ->where('scope_type', 'platform')
            ->where('scope_id', 0)
            ->first();
        self::assertNotNull($platform);
        self::assertSame(0, (int) $platform->order_count);
        self::assertSame('0.00', number_format((float) $platform->revenue_amount, 2, '.', ''));
        self::assertSame('0.0000', number_format((float) $platform->room_utilization_rate, 4, '.', ''));
        self::assertSame('0.0000', number_format((float) $platform->device_online_rate, 4, '.', ''));
    }

    private function seedReportFixtures(): void
    {
        DB::table('franchisees')->insert([
            [
                'id' => 1,
                'legacy_com_id' => 1,
                'name' => 'Franchisee A',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('stores')->insert([
            [
                'id' => 1,
                'legacy_store_id' => 1,
                'franchisee_id' => 1,
                'name' => 'Store A',
                'status' => 'active',
                'open_status' => 'open',
                'primary_business_type' => 'general',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'legacy_store_id' => 2,
                'franchisee_id' => 1,
                'name' => 'Store B',
                'status' => 'active',
                'open_status' => 'open',
                'primary_business_type' => 'general',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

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
            [
                'id' => 12,
                'store_id' => 2,
                'name' => 'Type B',
                'code' => 'type-b',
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
                'name' => 'Room A1',
                'code' => 'ROOM-A1',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 1,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 102,
                'store_id' => 2,
                'room_type_id' => 12,
                'name' => 'Room B1',
                'code' => 'ROOM-B1',
                'capacity' => 4,
                'status' => 'published',
                'sort' => 1,
                'enabled_flag' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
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
            [
                'id' => 203,
                'device_no' => 'DEV-B1',
                'store_id' => 2,
                'name' => 'Door B1',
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
                'id' => 204,
                'device_no' => 'DEV-B2',
                'store_id' => 2,
                'name' => 'Door B2',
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

        DB::table('device_health_hourly_stats')->insert([
            [
                'scope_type' => 'store',
                'scope_id' => 1,
                'stat_hour' => '2030-06-09 10:00:00',
                'total_devices' => 2,
                'online_devices' => 1,
                'offline_devices' => 1,
                'warning_alerts' => 0,
                'critical_alerts' => 0,
                'timeout_commands' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'scope_type' => 'store',
                'scope_id' => 2,
                'stat_hour' => '2030-06-09 10:00:00',
                'total_devices' => 2,
                'online_devices' => 2,
                'offline_devices' => 0,
                'warning_alerts' => 0,
                'critical_alerts' => 0,
                'timeout_commands' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'scope_type' => 'store',
                'scope_id' => 2,
                'stat_hour' => '2030-06-09 15:00:00',
                'total_devices' => 2,
                'online_devices' => 0,
                'offline_devices' => 2,
                'warning_alerts' => 0,
                'critical_alerts' => 0,
                'timeout_commands' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('orders')->insert([
            [
                'id' => 1,
                'order_no' => 'ORD-STORE-A-PAID',
                'order_type' => 'booking_room',
                'status' => 'COMPLETED',
                'store_id' => 1,
                'room_id' => 101,
                'original_amount' => '40.00',
                'final_amount' => '40.00',
                'ordered_at' => '2030-06-09 09:00:00',
                'paid_at' => '2030-06-09 09:10:00',
                'completed_at' => '2030-06-09 10:30:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'order_no' => 'ORD-STORE-B-PAID',
                'order_type' => 'booking_room',
                'status' => 'EXCEPTION',
                'store_id' => 2,
                'room_id' => 102,
                'original_amount' => '60.00',
                'final_amount' => '60.00',
                'ordered_at' => '2030-06-09 20:00:00',
                'paid_at' => null,
                'completed_at' => null,
                'created_at' => now(),
                'updated_at' => '2030-06-09 22:00:00',
            ],
        ]);

        DB::table('order_items')->insert([
            [
                'order_no' => 'ORD-STORE-A-PAID',
                'item_type' => 'room',
                'resource_id' => 101,
                'resource_name' => 'Room A1',
                'room_id' => 101,
                'start_at' => '2030-06-09 09:00:00',
                'end_at' => '2030-06-09 10:00:00',
                'quantity' => 1,
                'unit_price' => '40.00',
                'line_amount' => '40.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'order_no' => 'ORD-STORE-B-PAID',
                'item_type' => 'room',
                'resource_id' => 102,
                'resource_name' => 'Room B1',
                'room_id' => 102,
                'start_at' => '2030-06-09 23:00:00',
                'end_at' => '2030-06-10 00:30:00',
                'quantity' => 1,
                'unit_price' => '60.00',
                'line_amount' => '60.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('payment_transactions')->insert([
            [
                'payment_transaction_no' => 'PTX-STORE-A-PAID',
                'payment_order_no' => 'PORD-STORE-A-PAID',
                'order_no' => 'ORD-STORE-A-PAID',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => '40.00',
                'confirmed_amount' => '40.00',
                'summary_amount' => '40.00',
                'paid_at' => '2030-06-09 09:10:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_transaction_no' => 'PTX-STORE-B-PAID',
                'payment_order_no' => 'PORD-STORE-B-PAID',
                'order_no' => 'ORD-STORE-B-PAID',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => '60.00',
                'confirmed_amount' => '60.00',
                'summary_amount' => '60.00',
                'paid_at' => '2030-06-09 20:10:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('refund_transactions')->insert([
            [
                'refund_transaction_no' => 'RTX-STORE-A-001',
                'refund_no' => 'RF-STORE-A-001',
                'order_no' => 'ORD-STORE-A-PAID',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => '20.00',
                'confirmed_amount' => '20.00',
                'summary_amount' => '20.00',
                'reason' => 'user_cancel',
                'refunded_at' => '2030-06-09 11:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
