<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminAnalysisOverviewService
{
    public function __construct(
        private readonly DailyTrendQueryService $dailyTrendQueryService,
        private readonly DailyRankingQueryService $dailyRankingQueryService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        $date = $this->resolveDate($filters);
        $days = $this->resolveDays($filters);
        [$scopeType, $scopeId] = $this->resolveScope($filters);
        $hasDailyReports = Schema::hasTable('daily_reports');

        return [
            'generated_at' => CarbonImmutable::now()->format(DATE_ATOM),
            'scope' => [
                'stat_date' => $date->format('Y-m-d'),
                'generated_at' => CarbonImmutable::now()->format(DATE_ATOM),
                'start_date' => $date->subDays($days - 1)->format('Y-m-d'),
                'end_date' => $date->format('Y-m-d'),
                'days' => $days,
                'franchisee_id' => $scopeType === 'franchisee' ? $scopeId : (isset($filters['franchisee_id']) ? (int) $filters['franchisee_id'] : null),
                'store_id' => $scopeType === 'store' ? $scopeId : (isset($filters['store_id']) ? (int) $filters['store_id'] : null),
            ],
            'revenue_trend' => $this->dailyTrendQueryService->revenueTrend($days, $date, $scopeType, $scopeId),
            'order_trend' => $this->dailyTrendQueryService->orderTrend($days, $date, $scopeType, $scopeId),
            'store_revenue_ranking' => $this->storeRevenueRanking($date, $scopeType, $scopeId),
            'franchisee_revenue_ranking' => $this->franchiseeRevenueRanking($date, $scopeType, $scopeId),
            'room_utilization' => $this->roomUtilizationSummary($date, $scopeType, $scopeId),
            'hot_periods' => [
                'items' => $this->hotPeriods($date, $scopeType, $scopeId),
            ],
            'refund_rate' => $this->refundRateSummary($date, $scopeType, $scopeId),
            'device_online_rate' => $this->deviceOnlineSummary($date, $scopeType, $scopeId),
            'payment_channel_mix' => [
                'items' => $this->paymentChannelMix($date, $scopeType, $scopeId),
            ],
            'reservation_conversion' => $this->reservationConversionSummary($date, $scopeType, $scopeId),
            'metric_glossary' => $this->metricGlossary(),
            'jump_links' => [
                'orders' => [
                    'name' => 'orders',
                    'query' => $this->scopeQuery($scopeType, $scopeId),
                ],
                'stores' => [
                    'name' => 'stores',
                    'query' => $scopeType === 'store' ? ['store_id' => $scopeId] : [],
                ],
            ],
            'data_ready' => [
                'daily_reports' => $hasDailyReports,
                'ranking_reports' => Schema::hasTable('report_daily_details'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storeRevenueRanking(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        $ownerScopeType = $scopeType === 'store' ? 'platform' : $scopeType;
        $ownerScopeId = $scopeType === 'store' ? 0 : $scopeId;

        $items = $this->dailyRankingQueryService->listStoreRanking(
            $date,
            'revenue_amount',
            $ownerScopeType,
            $ownerScopeId,
            10,
        );

        if ($scopeType === 'store') {
            $items = array_values(array_filter($items, static fn (array $item): bool => (int) $item['subject_id'] === $scopeId));
        }

        return [
            'metric_code' => 'revenue_amount',
            'metric_label' => 'Revenue amount',
            'items' => array_map(fn (array $item): array => $this->mapStoreRankingItem($item), $items),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function franchiseeRevenueRanking(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        if ($scopeType === 'store') {
            $franchiseeId = $this->resolveStoreFranchiseeId($scopeId);
            $rows = $franchiseeId !== null
                ? array_filter(
                    $this->dailyRankingQueryService->listFranchiseeRanking($date, 'revenue_amount', 10),
                    static fn (array $item): bool => (int) $item['subject_id'] === $franchiseeId,
                )
                : [];

            return [
                'metric_code' => 'revenue_amount',
                'metric_label' => 'Revenue amount',
                'items' => array_map(fn (array $item): array => $this->mapFranchiseeRankingItem($item), $rows),
            ];
        }

        if ($scopeType === 'franchisee') {
            $rows = array_filter(
                $this->dailyRankingQueryService->listFranchiseeRanking($date, 'revenue_amount', 10),
                static fn (array $item): bool => (int) $item['subject_id'] === $scopeId,
            );

            return [
                'metric_code' => 'revenue_amount',
                'metric_label' => 'Revenue amount',
                'items' => array_map(fn (array $item): array => $this->mapFranchiseeRankingItem($item), $rows),
            ];
        }

        return [
            'metric_code' => 'revenue_amount',
            'metric_label' => 'Revenue amount',
            'items' => array_map(
                fn (array $item): array => $this->mapFranchiseeRankingItem($item),
                $this->dailyRankingQueryService->listFranchiseeRanking($date, 'revenue_amount', 10),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roomUtilizationSummary(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        $reports = $this->scopeReportsQuery($date, $scopeType, $scopeId)->get();
        $averageRate = $reports->avg(static fn (object $row): float => (float) $row->room_utilization_rate);

        $highCount = 0;
        $lowCount = 0;
        foreach ($reports as $report) {
            $rate = (float) $report->room_utilization_rate;
            if ($rate >= 0.6) {
                $highCount++;
            }
            if ($rate < 0.2) {
                $lowCount++;
            }
        }

        return [
            'average_rate' => $this->formatRate($averageRate),
            'high_utilization_store_count' => $highCount,
            'low_utilization_store_count' => $lowCount,
            'distribution' => [
                ['label' => '0%-20%', 'value' => $this->distributionRate($reports, 0.0, 0.2), 'store_count' => $this->distributionCount($reports, 0.0, 0.2)],
                ['label' => '20%-40%', 'value' => $this->distributionRate($reports, 0.2, 0.4), 'store_count' => $this->distributionCount($reports, 0.2, 0.4)],
                ['label' => '40%-60%', 'value' => $this->distributionRate($reports, 0.4, 0.6), 'store_count' => $this->distributionCount($reports, 0.4, 0.6)],
                ['label' => '60%+', 'value' => $this->distributionRate($reports, 0.6, null), 'store_count' => $this->distributionCount($reports, 0.6, null)],
            ],
            'jump_links' => [
                'stores' => [
                    'name' => 'stores',
                    'query' => $this->scopeQuery($scopeType, $scopeId),
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function hotPeriods(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        if (! Schema::hasTable('orders')) {
            return [];
        }

        $rows = DB::table('orders')
            ->selectRaw('HOUR(ordered_at) as hour_slot, COUNT(*) as order_count, SUM(final_amount) as revenue_amount')
            ->whereNotNull('ordered_at')
            ->whereBetween('ordered_at', [$date->startOfDay(), $date->endOfDay()])
            ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
            ->groupByRaw('HOUR(ordered_at)')
            ->orderByDesc('order_count')
            ->orderByRaw('HOUR(ordered_at)')
            ->limit(6)
            ->get();

        return $rows->map(function (object $row) use ($scopeType, $scopeId): array {
            $hour = (int) $row->hour_slot;

            return [
                'label' => sprintf('%02d:00-%02d:59', $hour, $hour),
                'order_count' => (int) $row->order_count,
                'revenue_amount' => $this->formatAmount($row->revenue_amount ?? 0),
                'jump_links' => [
                    'orders' => [
                        'name' => 'orders',
                        'query' => $this->scopeQuery($scopeType, $scopeId),
                    ],
                ],
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function refundRateSummary(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        $report = $this->singleScopeReport($date, $scopeType, $scopeId);
        $refundCount = (int) ($report?->refund_count ?? 0);
        $orderCount = (int) ($report?->order_count ?? 0);
        $refundAmount = (float) ($report?->refund_amount ?? 0);

        return [
            'refund_rate' => $this->formatRate($orderCount > 0 ? ($refundCount / $orderCount) : 0),
            'refund_order_count' => $refundCount,
            'total_order_count' => $orderCount,
            'refund_amount' => $this->formatAmount($refundAmount),
            'jump_links' => [
                'orders' => [
                    'name' => 'orders',
                    'query' => array_merge($this->scopeQuery($scopeType, $scopeId), ['refund_status' => 'processing']),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function deviceOnlineSummary(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        $report = $this->singleScopeReport($date, $scopeType, $scopeId);
        $payload = $this->decodeJson($report?->payload_json ?? null);
        $deviceOnline = is_array($payload['device_online'] ?? null) ? $payload['device_online'] : [];
        $totalDevices = (int) ($deviceOnline['total_devices'] ?? 0);
        $onlineDevices = (int) ($deviceOnline['online_devices'] ?? 0);
        $offlineDevices = max(0, $totalDevices - $onlineDevices);

        return [
            'online_rate' => $this->formatRate($report?->device_online_rate ?? 0),
            'online_device_count' => $onlineDevices,
            'offline_device_count' => $offlineDevices,
            'total_device_count' => $totalDevices,
            'affected_store_count' => $offlineDevices > 0 ? $this->countAffectedStores($scopeType, $scopeId) : 0,
            'jump_links' => [
                'devices' => [
                    'name' => 'device-alert-workbench',
                    'query' => ['online_status' => 'offline'],
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function paymentChannelMix(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        if (! Schema::hasTable('payment_transactions') || ! Schema::hasTable('orders')) {
            return [];
        }

        $rows = DB::table('payment_transactions')
            ->join('orders', 'orders.order_no', '=', 'payment_transactions.order_no')
            ->selectRaw('payment_transactions.channel_code, COUNT(*) as transaction_count, SUM(payment_transactions.confirmed_amount) as revenue_amount')
            ->where('payment_transactions.status', 'SUCCEEDED')
            ->whereBetween('payment_transactions.paid_at', [$date->startOfDay(), $date->endOfDay()])
            ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
            ->groupBy('payment_transactions.channel_code')
            ->orderByDesc('revenue_amount')
            ->get();

        return $rows->map(static function (object $row): array {
            return [
                'key' => (string) ($row->channel_code ?? 'unknown'),
                'label' => match ((string) ($row->channel_code ?? 'unknown')) {
                    'wechat' => '微信支付',
                    'balance' => '余额支付',
                    'coupon' => '卡券抵扣',
                    'douyin' => '抖音券',
                    default => (string) ($row->channel_code ?? 'unknown'),
                },
                'value' => (int) $row->transaction_count,
                'amount' => number_format((float) ($row->revenue_amount ?? 0), 2, '.', ''),
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function reservationConversionSummary(CarbonImmutable $date, string $scopeType, int $scopeId): array
    {
        if (! Schema::hasTable('reservations')) {
            return [
                'conversion_rate' => '0.0000',
                'reservation_count' => 0,
                'converted_count' => 0,
            ];
        }

        $query = DB::table('reservations')
            ->whereBetween('created_at', [$date->startOfDay(), $date->endOfDay()]);
        $this->applyScopeToReservations($query, $scopeType, $scopeId);

        $reservationCount = (int) (clone $query)->count();
        $convertedCount = (int) (clone $query)->whereNotNull('converted_at')->count();

        return [
            'conversion_rate' => $this->formatRate($reservationCount > 0 ? ($convertedCount / $reservationCount) : 0),
            'reservation_count' => $reservationCount,
            'converted_count' => $convertedCount,
            'jump_links' => [
                'orders' => [
                    'name' => 'reservations',
                    'query' => $this->scopeQuery($scopeType, $scopeId),
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function metricGlossary(): array
    {
        return [
            ['key' => 'revenue_amount', 'label' => '营收趋势', 'description' => '按支付成功时间统计 confirmed_amount，已退款金额单独展示。'],
            ['key' => 'refund_rate', 'label' => '退款率', 'description' => '按当日退款单数 / 当日订单数计算，不按金额占比。'],
            ['key' => 'reservation_conversion', 'label' => '预约转化率', 'description' => '按当日创建预约中 converted_at 不为空的比例计算。'],
            ['key' => 'room_utilization', 'label' => '房间使用率', 'description' => '使用日报中的 room_utilization_rate，范围 0 到 1。'],
            ['key' => 'device_online_rate', 'label' => '设备在线率', 'description' => '使用日报中的 device_online_rate，范围 0 到 1，仅统计 active 设备。'],
        ];
    }

    private function resolveDate(array $filters): CarbonImmutable
    {
        if (is_string($filters['stat_date'] ?? null) && $filters['stat_date'] !== '') {
            return CarbonImmutable::parse($filters['stat_date'])->startOfDay();
        }

        if (is_string($filters['date'] ?? null) && $filters['date'] !== '') {
            return CarbonImmutable::parse($filters['date'])->startOfDay();
        }

        return CarbonImmutable::now()->startOfDay();
    }

    private function resolveDays(array $filters): int
    {
        $days = isset($filters['days']) && is_numeric($filters['days']) ? (int) $filters['days'] : 7;

        return max(1, min($days, 30));
    }

    /**
     * @return array{0:string,1:int}
     */
    private function resolveScope(array $filters): array
    {
        if (isset($filters['store_id']) && is_numeric($filters['store_id'])) {
            return ['store', (int) $filters['store_id']];
        }

        if (isset($filters['franchisee_id']) && is_numeric($filters['franchisee_id'])) {
            return ['franchisee', (int) $filters['franchisee_id']];
        }

        return ['platform', 0];
    }

    private function singleScopeReport(CarbonImmutable $date, string $scopeType, int $scopeId): ?object
    {
        if (! Schema::hasTable('daily_reports')) {
            return null;
        }

        return DB::table('daily_reports')
            ->where('stat_date', $date->format('Y-m-d'))
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->first();
    }

    private function scopeReportsQuery(CarbonImmutable $date, string $scopeType, int $scopeId): Builder
    {
        if (! Schema::hasTable('daily_reports')) {
            return DB::query()->fromRaw('(SELECT 1 AS scope_id, "" AS scope_type, "" AS stat_date, 0 AS room_utilization_rate) AS daily_reports')->whereRaw('1 = 0');
        }

        $query = DB::table('daily_reports')
            ->where('stat_date', $date->format('Y-m-d'));

        if ($scopeType === 'store') {
            return $query->where('scope_type', 'store')->where('scope_id', $scopeId);
        }

        if ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            return $query->where('scope_type', 'store')->whereIn('scope_id', $storeIds === [] ? [0] : $storeIds);
        }

        return $query->where('scope_type', 'store');
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function mapStoreRankingItem(array $item): array
    {
        $payload = is_array($item['payload_json'] ?? null) ? $item['payload_json'] : [];

        return [
            'store_id' => (int) $item['subject_id'],
            'store_name' => (string) $item['subject_name'],
            'franchisee_id' => isset($payload['franchisee_id']) ? (int) $payload['franchisee_id'] : null,
            'franchisee_name' => $payload['franchisee_name'] ?? null,
            'city' => $payload['city'] ?? null,
            'district' => $payload['district'] ?? null,
            'revenue_amount' => $this->formatAmount($payload['revenue_amount'] ?? $item['metric_value']),
            'order_count' => isset($payload['order_count']) ? (int) $payload['order_count'] : null,
            'refund_count' => isset($payload['refund_count']) ? (int) $payload['refund_count'] : null,
            'room_utilization_rate' => isset($payload['room_utilization_rate']) ? $this->formatRate($payload['room_utilization_rate']) : null,
            'device_online_rate' => isset($payload['device_online_rate']) ? $this->formatRate($payload['device_online_rate']) : null,
            'context_text' => $payload['franchisee_name'] ?? null,
            'jump_links' => [
                'store_detail' => [
                    'name' => 'stores',
                    'query' => [
                        'mode' => 'detail',
                        'store_id' => (int) $item['subject_id'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function mapFranchiseeRankingItem(array $item): array
    {
        $payload = is_array($item['payload_json'] ?? null) ? $item['payload_json'] : [];

        return [
            'franchisee_id' => (int) $item['subject_id'],
            'franchisee_name' => (string) $item['subject_name'],
            'store_count' => isset($payload['store_count']) ? (int) $payload['store_count'] : null,
            'active_store_count' => isset($payload['active_store_count']) ? (int) $payload['active_store_count'] : null,
            'revenue_amount' => $this->formatAmount($payload['revenue_amount'] ?? $item['metric_value']),
            'order_count' => isset($payload['order_count']) ? (int) $payload['order_count'] : null,
            'refund_count' => isset($payload['refund_count']) ? (int) $payload['refund_count'] : null,
            'context_text' => isset($payload['store_count']) ? '门店数 '.$payload['store_count'] : null,
            'jump_links' => [
                'franchisee_detail' => [
                    'name' => 'franchisee-detail',
                    'params' => [
                        'franchiseeId' => (int) $item['subject_id'],
                    ],
                ],
            ],
        ];
    }

    private function countAffectedStores(string $scopeType, int $scopeId): int
    {
        if (! Schema::hasTable('devices')) {
            return 0;
        }

        $query = DB::table('devices')
            ->where('status', 'active')
            ->where('online_status', 'offline');

        if ($scopeType === 'store') {
            $query->where('store_id', $scopeId);
        } elseif ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                return 0;
            }
            $query->whereIn('store_id', $storeIds);
        }

        return (int) $query->distinct('store_id')->count('store_id');
    }

    private function distributionCount(iterable $reports, float $min, ?float $max): int
    {
        $count = 0;
        foreach ($reports as $report) {
            $rate = (float) $report->room_utilization_rate;
            if ($rate >= $min && ($max === null || $rate < $max)) {
                $count++;
            }
        }

        return $count;
    }

    private function distributionRate(iterable $reports, float $min, ?float $max): string
    {
        $rows = is_array($reports) ? $reports : iterator_to_array($reports);
        $total = count($rows);
        if ($total === 0) {
            return '0.0000';
        }

        return $this->formatRate($this->distributionCount($rows, $min, $max) / $total);
    }

    private function resolveStoreFranchiseeId(int $storeId): ?int
    {
        if (! Schema::hasTable('stores')) {
            return null;
        }

        $franchiseeId = DB::table('stores')->where('id', $storeId)->value('franchisee_id');

        return $franchiseeId !== null ? (int) $franchiseeId : null;
    }

    private function storeHasColumn(string $column): bool
    {
        return Schema::hasTable('stores') && Schema::hasColumn('stores', $column);
    }

    /**
     * @return list<int>
     */
    private function resolveStoreIdsForFranchisee(int $franchiseeId): array
    {
        if (! Schema::hasTable('stores')) {
            return [];
        }

        return DB::table('stores')
            ->whereNull('deleted_at')
            ->where('franchisee_id', $franchiseeId)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function scopeQuery(string $scopeType, int $scopeId): array
    {
        return match ($scopeType) {
            'store' => ['store_id' => $scopeId],
            'franchisee' => ['franchisee_id' => $scopeId],
            default => [],
        };
    }

    private function applyScopeToOrders(Builder $query, string $scopeType, int $scopeId): void
    {
        if ($scopeType === 'store') {
            $query->where('orders.store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn('orders.store_id', $storeIds);
        }
    }

    private function applyScopeToReservations(Builder $query, string $scopeType, int $scopeId): void
    {
        if ($scopeType === 'store') {
            $query->where('store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn('store_id', $storeIds);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\JsonException) {
            return [];
        }
    }

    private function formatAmount(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function formatRate(mixed $value): string
    {
        return number_format((float) $value, 4, '.', '');
    }
}
