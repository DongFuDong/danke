<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\DataAnalysis;

use App\Modules\DataAnalysis\Application\Services\StoreHealthScoringService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreHealthScoringServiceTest extends TestCase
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

    public function test_store_health_score_breaks_down_five_dimensions(): void
    {
        $this->seedBaseStoreFixture();
        $this->seedStoreReportBaseline(storeId: 1, revenueAmounts: [200, 210, 190, 205]);
        $this->seedCurrentDailyReport(
            storeId: 1,
            statDate: '2030-06-10',
            revenueAmount: 50,
            refundAmount: 10,
            roomUtilizationRate: 0.08,
            deviceOnlineRate: 0.80,
        );
        $this->seedCleaningLogsForStoreOne();

        /** @var StoreHealthScoringService $service */
        $service = $this->app->make(StoreHealthScoringService::class);
        $result = $service->score([
            'date' => '2030-06-10',
            'store_id' => 1,
        ]);

        self::assertSame('2030-06-10', $result['stat_date']);
        self::assertSame(1, $result['store_count']);
        self::assertCount(1, $result['items']);

        $item = $result['items'][0];
        self::assertSame(4.0, $item['revenue_score']);
        self::assertSame(6.0, $item['refund_score']);
        self::assertSame(5.0, $item['device_score']);
        self::assertSame(5.0, $item['cleaning_score']);
        self::assertSame(0.0, $item['utilization_score']);
        self::assertSame(20.0, $item['total_score']);

        self::assertSame(2, $item['payload_json']['factors']['cleaning']['metrics']['wait_clean_events']);
        self::assertSame(1, $item['payload_json']['factors']['cleaning']['metrics']['timely_completed_events']);

        $stored = DB::table('store_health_scores')
            ->where('stat_date', '2030-06-10')
            ->where('store_id', 1)
            ->first();
        self::assertNotNull($stored);
        self::assertSame('20.00', number_format((float) $stored->total_score, 2, '.', ''));
    }

    public function test_store_health_score_uses_neutral_revenue_and_full_cleaning_when_baseline_missing(): void
    {
        $this->seedBaseStoreFixture();
        $this->seedCurrentDailyReport(
            storeId: 2,
            statDate: '2030-06-10',
            revenueAmount: 20,
            refundAmount: 0,
            roomUtilizationRate: 0.30,
            deviceOnlineRate: 0.99,
        );

        /** @var StoreHealthScoringService $service */
        $service = $this->app->make(StoreHealthScoringService::class);
        $result = $service->score([
            'date' => '2030-06-10',
            'store_id' => 2,
        ]);

        $item = $result['items'][0];
        self::assertSame(15.0, $item['revenue_score']);
        self::assertSame(20.0, $item['refund_score']);
        self::assertSame(20.0, $item['device_score']);
        self::assertSame(20.0, $item['cleaning_score']);
        self::assertSame(14.0, $item['utilization_score']);
        self::assertTrue($item['payload_json']['factors']['revenue']['baseline_missing']);
        self::assertSame(0, $item['payload_json']['factors']['cleaning']['metrics']['wait_clean_events']);
    }

    private function seedBaseStoreFixture(): void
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
    }

    /**
     * @param list<int|float> $revenueAmounts
     */
    private function seedStoreReportBaseline(int $storeId, array $revenueAmounts): void
    {
        $rows = [];
        foreach ($revenueAmounts as $offset => $revenueAmount) {
            $statDate = CarbonImmutable::parse('2030-06-10')->subDays(count($revenueAmounts) - $offset)->format('Y-m-d');
            $rows[] = [
                'stat_date' => $statDate,
                'scope_type' => 'store',
                'scope_id' => $storeId,
                'order_count' => 5,
                'paid_order_count' => 5,
                'refund_count' => 0,
                'revenue_amount' => $revenueAmount,
                'refund_amount' => 0,
                'net_revenue_amount' => $revenueAmount,
                'room_utilization_rate' => 0.40,
                'device_online_rate' => 0.98,
                'generated_at' => now(),
                'payload_json' => json_encode([], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('daily_reports')->insert($rows);
    }

    private function seedCurrentDailyReport(
        int $storeId,
        string $statDate,
        float $revenueAmount,
        float $refundAmount,
        float $roomUtilizationRate,
        float $deviceOnlineRate,
    ): void {
        DB::table('daily_reports')->insert([
            'stat_date' => $statDate,
            'scope_type' => 'store',
            'scope_id' => $storeId,
            'order_count' => 2,
            'paid_order_count' => 1,
            'refund_count' => $refundAmount > 0 ? 1 : 0,
            'revenue_amount' => $revenueAmount,
            'refund_amount' => $refundAmount,
            'net_revenue_amount' => $revenueAmount - $refundAmount,
            'room_utilization_rate' => $roomUtilizationRate,
            'device_online_rate' => $deviceOnlineRate,
            'generated_at' => now(),
            'payload_json' => json_encode([], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedCleaningLogsForStoreOne(): void
    {
        DB::table('room_state_logs')->insert([
            [
                'room_id' => 101,
                'store_id' => 1,
                'from_status' => 'IN_USE',
                'to_status' => 'WAIT_CLEAN',
                'action' => 'room_use_finished',
                'action_type' => 'system',
                'state_version' => 1,
                'operator_type' => 'system',
                'source' => 'test',
                'occurred_at' => '2030-06-10 09:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'room_id' => 101,
                'store_id' => 1,
                'from_status' => 'WAIT_CLEAN',
                'to_status' => 'IDLE',
                'action' => 'room_clean_finished',
                'action_type' => 'system',
                'state_version' => 2,
                'operator_type' => 'system',
                'source' => 'test',
                'occurred_at' => '2030-06-10 09:20:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'room_id' => 102,
                'store_id' => 1,
                'from_status' => 'IN_USE',
                'to_status' => 'WAIT_CLEAN',
                'action' => 'room_use_finished',
                'action_type' => 'system',
                'state_version' => 1,
                'operator_type' => 'system',
                'source' => 'test',
                'occurred_at' => '2030-06-10 10:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'room_id' => 102,
                'store_id' => 1,
                'from_status' => 'WAIT_CLEAN',
                'to_status' => 'IDLE',
                'action' => 'room_clean_finished',
                'action_type' => 'system',
                'state_version' => 2,
                'operator_type' => 'system',
                'source' => 'test',
                'occurred_at' => '2030-06-10 12:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
