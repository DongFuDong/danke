<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DailyReportGenerationService
{
    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function generate(array $options = []): array
    {
        $dates = $this->resolveDates($options);
        $generated = [];

        foreach ($dates as $date) {
            $generated[] = $this->generateForDate($date, $options);
        }

        return [
            'generated_dates' => array_map(static fn (array $item): string => (string) $item['stat_date'], $generated),
            'date_count' => count($generated),
            'reports_written' => array_sum(array_map(static fn (array $item): int => (int) $item['report_count'], $generated)),
            'detail_rows_written' => array_sum(array_map(static fn (array $item): int => (int) $item['detail_row_count'], $generated)),
            'items' => $generated,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function generateForDate(CarbonImmutable $date, array $options = []): array
    {
        if (! Schema::hasTable('daily_reports') || ! Schema::hasTable('report_daily_details')) {
            throw new \RuntimeException('Daily report tables are not ready.');
        }

        $statDate = $date->format('Y-m-d');
        $generatedAt = CarbonImmutable::now();

        return DB::transaction(function () use ($date, $options, $statDate, $generatedAt): array {
            $storeScopes = $this->resolveStoreScopes($options);
            $franchiseeScopes = $this->resolveFranchiseeScopes($storeScopes, $options);
            $reportRows = [];

            $platformSummary = $this->buildScopeSummary($date, 'platform', 0, 'Platform');
            $reportRows[] = $platformSummary;

            foreach ($franchiseeScopes as $scope) {
                $reportRows[] = $this->buildScopeSummary($date, 'franchisee', (int) $scope['id'], (string) $scope['name']);
            }

            foreach ($storeScopes as $scope) {
                $reportRows[] = $this->buildScopeSummary($date, 'store', (int) $scope['id'], (string) $scope['name']);
            }

            $this->upsertDailyReports($reportRows, $generatedAt);

            $detailRows = $this->buildRankingDetailRows($statDate, $storeScopes, $franchiseeScopes, $reportRows, $generatedAt);
            if ($detailRows !== []) {
                $this->deleteDetailRowsByUniqueKeys($detailRows);
                DB::table('report_daily_details')->insert($detailRows);
            }

            return [
                'stat_date' => $statDate,
                'report_count' => count($reportRows),
                'detail_row_count' => count($detailRows),
            ];
        });
    }

    /**
     * @param list<array{id:int,name:string,franchisee_id:int}> $storeScopes
     * @param list<array{id:int,name:string}> $franchiseeScopes
     * @param list<array<string, mixed>> $reportRows
     * @return list<array<string, mixed>>
     */
    private function buildRankingDetailRows(
        string $statDate,
        array $storeScopes,
        array $franchiseeScopes,
        array $reportRows,
        CarbonImmutable $generatedAt,
    ): array {
        $summaryMap = [];
        foreach ($reportRows as $row) {
            $summaryMap[$row['scope_type'].':'.$row['scope_id']] = $row;
        }

        $rows = [];
        $metricCodes = ['revenue_amount', 'order_count', 'refund_count', 'room_utilization_rate', 'device_online_rate'];

        foreach ($storeScopes as $scope) {
            $summary = $summaryMap['store:'.$scope['id']] ?? null;
            if (! is_array($summary)) {
                continue;
            }

            foreach ($metricCodes as $metricCode) {
                $rows[] = $this->makeDetailRow(
                    statDate: $statDate,
                    ownerScopeType: 'platform',
                    ownerScopeId: 0,
                    subjectType: 'store',
                    subjectId: (int) $scope['id'],
                    subjectName: (string) $scope['name'],
                    detailType: 'store_ranking',
                    metricCode: $metricCode,
                    metricValue: $this->summaryMetricValue($summary, $metricCode),
                    payload: $summary,
                    generatedAt: $generatedAt,
                );
            }
        }

        foreach ($franchiseeScopes as $scope) {
            $summary = $summaryMap['franchisee:'.$scope['id']] ?? null;
            if (! is_array($summary)) {
                continue;
            }

            foreach ($metricCodes as $metricCode) {
                $rows[] = $this->makeDetailRow(
                    statDate: $statDate,
                    ownerScopeType: 'platform',
                    ownerScopeId: 0,
                    subjectType: 'franchisee',
                    subjectId: (int) $scope['id'],
                    subjectName: (string) $scope['name'],
                    detailType: 'franchisee_ranking',
                    metricCode: $metricCode,
                    metricValue: $this->summaryMetricValue($summary, $metricCode),
                    payload: $summary,
                    generatedAt: $generatedAt,
                );
            }
        }

        foreach ($franchiseeScopes as $franchisee) {
            foreach ($storeScopes as $store) {
                if ((int) $store['franchisee_id'] !== (int) $franchisee['id']) {
                    continue;
                }

                $summary = $summaryMap['store:'.$store['id']] ?? null;
                if (! is_array($summary)) {
                    continue;
                }

                foreach ($metricCodes as $metricCode) {
                    $rows[] = $this->makeDetailRow(
                        statDate: $statDate,
                        ownerScopeType: 'franchisee',
                        ownerScopeId: (int) $franchisee['id'],
                        subjectType: 'store',
                        subjectId: (int) $store['id'],
                        subjectName: (string) $store['name'],
                        detailType: 'store_ranking',
                        metricCode: $metricCode,
                        metricValue: $this->summaryMetricValue($summary, $metricCode),
                        payload: $summary,
                        generatedAt: $generatedAt,
                    );
                }
            }
        }

        return $rows;
    }

    /**
     * @return list<array{id:int,name:string,franchisee_id:int}>
     */
    private function resolveStoreScopes(array $options): array
    {
        if (! Schema::hasTable('stores')) {
            return [];
        }

        $query = DB::table('stores')
            ->select(['id', 'name', 'franchisee_id'])
            ->whereNull('deleted_at');

        if (isset($options['store_id']) && is_numeric($options['store_id'])) {
            $query->where('id', (int) $options['store_id']);
        }

        if (isset($options['franchisee_id']) && is_numeric($options['franchisee_id'])) {
            $query->where('franchisee_id', (int) $options['franchisee_id']);
        }

        return $query->orderBy('id')->get()->map(static function (object $row): array {
            return [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'franchisee_id' => (int) $row->franchisee_id,
            ];
        })->all();
    }

    /**
     * @param list<array{id:int,name:string,franchisee_id:int}> $storeScopes
     * @return list<array{id:int,name:string}>
     */
    private function resolveFranchiseeScopes(array $storeScopes, array $options): array
    {
        $franchiseeIds = array_values(array_unique(array_map(
            static fn (array $scope): int => (int) $scope['franchisee_id'],
            array_filter($storeScopes, static fn (array $scope): bool => (int) $scope['franchisee_id'] > 0)
        )));

        if ($franchiseeIds === []) {
            if (isset($options['franchisee_id']) && is_numeric($options['franchisee_id'])) {
                $franchiseeIds = [(int) $options['franchisee_id']];
            } else {
                return [];
            }
        }

        if (! Schema::hasTable('franchisees')) {
            return array_map(static fn (int $id): array => [
                'id' => $id,
                'name' => 'Franchisee #'.$id,
            ], $franchiseeIds);
        }

        return DB::table('franchisees')
            ->select(['id', 'name'])
            ->whereIn('id', $franchiseeIds)
            ->orderBy('id')
            ->get()
            ->map(static function (object $row): array {
                return [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                ];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildScopeSummary(
        CarbonImmutable $date,
        string $scopeType,
        int $scopeId,
        string $scopeName,
    ): array {
        [$startAt, $endAt] = [$date->startOfDay(), $date->endOfDay()];
        $orderCount = $this->countOrders($startAt, $endAt, $scopeType, $scopeId, 'ordered_at');
        $paidOrderCount = $this->countOrders($startAt, $endAt, $scopeType, $scopeId, 'paid_at');
        $refundCount = $this->countRefunds($startAt, $endAt, $scopeType, $scopeId);
        $revenueAmount = $this->sumPayments($startAt, $endAt, $scopeType, $scopeId);
        $refundAmount = $this->sumRefunds($startAt, $endAt, $scopeType, $scopeId);
        $roomUtilization = $this->resolveRoomUtilization($startAt, $endAt, $scopeType, $scopeId);
        $deviceOnline = $this->resolveDeviceOnlineRate($startAt, $endAt, $scopeType, $scopeId);
        $scopeMeta = $this->resolveScopeMeta($scopeType, $scopeId);

        return [
            'stat_date' => $date->format('Y-m-d'),
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'scope_name' => $scopeName,
            'order_count' => $orderCount,
            'paid_order_count' => $paidOrderCount,
            'refund_count' => $refundCount,
            'revenue_amount' => $revenueAmount,
            'refund_amount' => $refundAmount,
            'net_revenue_amount' => round($revenueAmount - $refundAmount, 2),
            'room_utilization_rate' => $roomUtilization['rate'],
            'device_online_rate' => $deviceOnline['rate'],
            'payload_json' => [
                'scope_name' => $scopeName,
                'scope_meta' => $scopeMeta,
                'franchisee_id' => $scopeMeta['franchisee_id'] ?? null,
                'franchisee_name' => $scopeMeta['franchisee_name'] ?? null,
                'store_count' => $scopeMeta['store_count'] ?? null,
                'active_store_count' => $scopeMeta['active_store_count'] ?? null,
                'city' => $scopeMeta['city'] ?? null,
                'district' => $scopeMeta['district'] ?? null,
                'revenue_amount' => $revenueAmount,
                'refund_amount' => $refundAmount,
                'order_count' => $orderCount,
                'refund_count' => $refundCount,
                'paid_order_count' => $paidOrderCount,
                'net_revenue_amount' => round($revenueAmount - $refundAmount, 2),
                'room_utilization' => $roomUtilization,
                'device_online' => $deviceOnline,
            ],
        ];
    }

    private function countOrders(CarbonImmutable $startAt, CarbonImmutable $endAt, string $scopeType, int $scopeId, string $timeField): int
    {
        if (! Schema::hasTable('orders')) {
            return 0;
        }

        $query = DB::table('orders')->whereNotNull($timeField)->whereBetween($timeField, [$startAt, $endAt]);
        $this->applyScopeToOrders($query, $scopeType, $scopeId);

        return (int) $query->count();
    }

    private function countRefunds(CarbonImmutable $startAt, CarbonImmutable $endAt, string $scopeType, int $scopeId): int
    {
        if (! Schema::hasTable('refund_transactions') || ! Schema::hasTable('orders')) {
            return 0;
        }

        $query = DB::table('refund_transactions')
            ->join('orders', 'orders.order_no', '=', 'refund_transactions.order_no')
            ->where('refund_transactions.status', 'SUCCEEDED')
            ->whereBetween('refund_transactions.refunded_at', [$startAt, $endAt]);
        $this->applyScopeToOrders($query, $scopeType, $scopeId, 'orders');

        return (int) $query->count();
    }

    private function sumPayments(CarbonImmutable $startAt, CarbonImmutable $endAt, string $scopeType, int $scopeId): float
    {
        if (! Schema::hasTable('payment_transactions') || ! Schema::hasTable('orders')) {
            return 0.0;
        }

        $query = DB::table('payment_transactions')
            ->join('orders', 'orders.order_no', '=', 'payment_transactions.order_no')
            ->where('payment_transactions.status', 'SUCCEEDED')
            ->whereNotNull('payment_transactions.order_no')
            ->whereBetween('payment_transactions.paid_at', [$startAt, $endAt]);
        $this->applyScopeToOrders($query, $scopeType, $scopeId, 'orders');

        return round((float) $query->sum('payment_transactions.confirmed_amount'), 2);
    }

    private function sumRefunds(CarbonImmutable $startAt, CarbonImmutable $endAt, string $scopeType, int $scopeId): float
    {
        if (! Schema::hasTable('refund_transactions') || ! Schema::hasTable('orders')) {
            return 0.0;
        }

        $query = DB::table('refund_transactions')
            ->join('orders', 'orders.order_no', '=', 'refund_transactions.order_no')
            ->where('refund_transactions.status', 'SUCCEEDED')
            ->whereBetween('refund_transactions.refunded_at', [$startAt, $endAt]);
        $this->applyScopeToOrders($query, $scopeType, $scopeId, 'orders');

        return round((float) $query->sum('refund_transactions.confirmed_amount'), 2);
    }

    /**
     * @return array{rate:float,used_minutes:int,available_minutes:int}
     */
    private function resolveRoomUtilization(
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        string $scopeType,
        int $scopeId,
    ): array {
        if (! Schema::hasTable('rooms')) {
            return [
                'rate' => 0.0,
                'used_minutes' => 0,
                'available_minutes' => 0,
            ];
        }

        $roomsQuery = DB::table('rooms')
            ->whereNull('deleted_at')
            ->where('enabled_flag', 1)
            ->where('status', 'published');
        $this->applyScopeToRooms($roomsQuery, $scopeType, $scopeId);

        $roomIds = $roomsQuery->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $roomCount = count($roomIds);
        $availableMinutes = $roomCount * 24 * 60;

        if ($roomIds === [] || ! Schema::hasTable('order_items')) {
            return [
                'rate' => 0.0,
                'used_minutes' => 0,
                'available_minutes' => $availableMinutes,
            ];
        }

        $items = DB::table('order_items')
            ->select(['room_id', 'start_at', 'end_at'])
            ->whereIn('room_id', $roomIds)
            ->whereNotNull('start_at')
            ->whereNotNull('end_at')
            ->where('start_at', '<', $endAt->format('Y-m-d H:i:s'))
            ->where('end_at', '>', $startAt->format('Y-m-d H:i:s'))
            ->get();

        $usedMinutes = 0;
        foreach ($items as $item) {
            $effectiveStart = CarbonImmutable::parse((string) $item->start_at);
            $effectiveEnd = CarbonImmutable::parse((string) $item->end_at);
            if ($effectiveEnd->lte($startAt) || $effectiveStart->gte($endAt)) {
                continue;
            }

            $sliceStart = $effectiveStart->lt($startAt) ? $startAt : $effectiveStart;
            $sliceEnd = $effectiveEnd->gt($endAt) ? $endAt : $effectiveEnd;
            $usedMinutes += max(0, (int) ceil($sliceStart->diffInSeconds($sliceEnd) / 60));
        }

        $rate = $availableMinutes > 0 ? round($usedMinutes / $availableMinutes, 4) : 0.0;

        return [
            'rate' => $rate,
            'used_minutes' => $usedMinutes,
            'available_minutes' => $availableMinutes,
        ];
    }

    /**
     * @return array{rate:float,source:string,total_devices:int,online_weight:int,total_weight:int}
     */
    private function resolveDeviceOnlineRate(
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        string $scopeType,
        int $scopeId,
    ): array {
        $hourlyStats = $this->resolveDeviceHourlyStats($startAt, $endAt, $scopeType, $scopeId);
        if ($hourlyStats['total_weight'] > 0) {
            return [
                'rate' => round($hourlyStats['online_weight'] / $hourlyStats['total_weight'], 4),
                'source' => 'device_health_hourly_stats',
                'total_devices' => $hourlyStats['total_devices'],
                'online_weight' => $hourlyStats['online_weight'],
                'total_weight' => $hourlyStats['total_weight'],
            ];
        }

        $fallback = $this->resolveDeviceStatusFallback($startAt, $endAt, $scopeType, $scopeId);

        return [
            'rate' => $fallback['rate'],
            'source' => 'device_status_logs',
            'total_devices' => $fallback['total_devices'],
            'online_weight' => $fallback['online_devices'],
            'total_weight' => $fallback['total_devices'],
        ];
    }

    /**
     * @return array{total_devices:int,online_weight:int,total_weight:int}
     */
    private function resolveDeviceHourlyStats(
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        string $scopeType,
        int $scopeId,
    ): array {
        if (! Schema::hasTable('device_health_hourly_stats')) {
            return ['total_devices' => 0, 'online_weight' => 0, 'total_weight' => 0];
        }

        $query = DB::table('device_health_hourly_stats')
            ->selectRaw('SUM(online_devices) as online_weight, SUM(total_devices) as total_weight, MAX(total_devices) as total_devices')
            ->whereBetween('stat_hour', [$startAt, $endAt]);

        if ($scopeType === 'store') {
            $query->where('scope_type', 'store')->where('scope_id', $scopeId);
        } elseif ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                return ['total_devices' => 0, 'online_weight' => 0, 'total_weight' => 0];
            }

            $query->where('scope_type', 'store')->whereIn('scope_id', $storeIds);
        } else {
            $platformQuery = clone $query;
            $platformQuery->where('scope_type', 'platform')->where('scope_id', 0);
            $platform = $platformQuery->first();
            if ($platform !== null && (int) ($platform->total_weight ?? 0) > 0) {
                return [
                    'total_devices' => (int) ($platform->total_devices ?? 0),
                    'online_weight' => (int) ($platform->online_weight ?? 0),
                    'total_weight' => (int) ($platform->total_weight ?? 0),
                ];
            }

            $query->where('scope_type', 'store');
        }

        $row = $query->first();

        return [
            'total_devices' => (int) ($row->total_devices ?? 0),
            'online_weight' => (int) ($row->online_weight ?? 0),
            'total_weight' => (int) ($row->total_weight ?? 0),
        ];
    }

    /**
     * @return array{rate:float,total_devices:int,online_devices:int}
     */
    private function resolveDeviceStatusFallback(
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        string $scopeType,
        int $scopeId,
    ): array {
        if (! Schema::hasTable('devices')) {
            return ['rate' => 0.0, 'total_devices' => 0, 'online_devices' => 0];
        }

        $devicesQuery = DB::table('devices')
            ->select(['id', 'online_status'])
            ->where('status', 'active');
        $this->applyScopeToDevices($devicesQuery, $scopeType, $scopeId);
        $devices = $devicesQuery->get();
        $totalDevices = $devices->count();

        if ($totalDevices === 0) {
            return ['rate' => 0.0, 'total_devices' => 0, 'online_devices' => 0];
        }

        if (! Schema::hasTable('device_status_logs')) {
            $onlineDevices = $devices->filter(static fn (object $row): bool => (string) $row->online_status === 'online')->count();

            return [
                'rate' => round($onlineDevices / $totalDevices, 4),
                'total_devices' => $totalDevices,
                'online_devices' => $onlineDevices,
            ];
        }

        $latestStatusRows = DB::table('device_status_logs as logs')
            ->join(DB::raw('(SELECT device_id, MAX(occurred_at) as max_occurred_at FROM device_status_logs WHERE occurred_at BETWEEN "'.$startAt->format('Y-m-d H:i:s').'" AND "'.$endAt->format('Y-m-d H:i:s').'" GROUP BY device_id) as latest'), function ($join): void {
                $join->on('logs.device_id', '=', 'latest.device_id')
                    ->on('logs.occurred_at', '=', 'latest.max_occurred_at');
            })
            ->select(['logs.device_id', 'logs.online_status'])
            ->get()
            ->keyBy(static fn (object $row): int => (int) $row->device_id);

        $onlineDevices = 0;
        foreach ($devices as $device) {
            $status = $latestStatusRows[(int) $device->id]->online_status ?? $device->online_status;
            if ((string) $status === 'online') {
                $onlineDevices++;
            }
        }

        return [
            'rate' => round($onlineDevices / $totalDevices, 4),
            'total_devices' => $totalDevices,
            'online_devices' => $onlineDevices,
        ];
    }

    /**
     * @param list<array<string, mixed>> $reportRows
     */
    private function upsertDailyReports(array $reportRows, CarbonImmutable $generatedAt): void
    {
        $records = array_map(function (array $row) use ($generatedAt): array {
            return [
                'stat_date' => $row['stat_date'],
                'scope_type' => $row['scope_type'],
                'scope_id' => $row['scope_id'],
                'order_count' => $row['order_count'],
                'paid_order_count' => $row['paid_order_count'],
                'refund_count' => $row['refund_count'],
                'revenue_amount' => number_format((float) $row['revenue_amount'], 2, '.', ''),
                'refund_amount' => number_format((float) $row['refund_amount'], 2, '.', ''),
                'net_revenue_amount' => number_format((float) $row['net_revenue_amount'], 2, '.', ''),
                'room_utilization_rate' => number_format((float) $row['room_utilization_rate'], 4, '.', ''),
                'device_online_rate' => number_format((float) $row['device_online_rate'], 4, '.', ''),
                'generated_at' => $generatedAt->format('Y-m-d H:i:s'),
                'payload_json' => json_encode($row['payload_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => $generatedAt->format('Y-m-d H:i:s'),
                'updated_at' => $generatedAt->format('Y-m-d H:i:s'),
            ];
        }, $reportRows);

        DB::table('daily_reports')->upsert(
            $records,
            ['scope_type', 'scope_id', 'stat_date'],
            [
                'order_count',
                'paid_order_count',
                'refund_count',
                'revenue_amount',
                'refund_amount',
                'net_revenue_amount',
                'room_utilization_rate',
                'device_online_rate',
                'generated_at',
                'payload_json',
                'updated_at',
            ]
        );
    }

    /**
     * @param list<array<string, mixed>> $detailRows
     */
    private function deleteDetailRowsByUniqueKeys(array $detailRows): void
    {
        foreach ($detailRows as $row) {
            DB::table('report_daily_details')
                ->where('stat_date', $row['stat_date'])
                ->where('owner_scope_type', $row['owner_scope_type'])
                ->where('owner_scope_id', $row['owner_scope_id'])
                ->where('subject_type', $row['subject_type'])
                ->where('subject_id', $row['subject_id'])
                ->where('detail_type', $row['detail_type'])
                ->where('metric_code', $row['metric_code'])
                ->delete();
        }
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     */
    private function applyScopeToOrders(object $query, string $scopeType, int $scopeId, string $ordersTable = 'orders'): void
    {
        if ($scopeType === 'store') {
            $query->where($ordersTable.'.store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn($ordersTable.'.store_id', $storeIds);
        }
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     */
    private function applyScopeToRooms(object $query, string $scopeType, int $scopeId): void
    {
        if ($scopeType === 'store') {
            $query->where('store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee' && Schema::hasTable('stores')) {
            $query->whereIn('store_id', $this->resolveStoreIdsForFranchisee($scopeId));
        }
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     */
    private function applyScopeToDevices(object $query, string $scopeType, int $scopeId): void
    {
        if ($scopeType === 'store') {
            $query->where('store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee' && Schema::hasTable('stores')) {
            $query->whereIn('store_id', $this->resolveStoreIdsForFranchisee($scopeId));
        }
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
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function makeDetailRow(
        string $statDate,
        string $ownerScopeType,
        int $ownerScopeId,
        string $subjectType,
        int $subjectId,
        string $subjectName,
        string $detailType,
        string $metricCode,
        float $metricValue,
        array $payload,
        CarbonImmutable $generatedAt,
    ): array {
        return [
            'stat_date' => $statDate,
            'owner_scope_type' => $ownerScopeType,
            'owner_scope_id' => $ownerScopeId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_name' => $subjectName,
            'detail_type' => $detailType,
            'metric_code' => $metricCode,
            'metric_value' => number_format($metricValue, 4, '.', ''),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => $generatedAt->format('Y-m-d H:i:s'),
            'updated_at' => $generatedAt->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param array<string, mixed> $summary
     */
    private function summaryMetricValue(array $summary, string $metricCode): float
    {
        $value = $summary[$metricCode] ?? 0;

        return round((float) $value, 4);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveScopeMeta(string $scopeType, int $scopeId): array
    {
        if ($scopeType === 'store' && Schema::hasTable('stores')) {
            $selects = [
                'stores.franchisee_id',
                'franchisees.name as franchisee_name',
            ];
            if (Schema::hasColumn('stores', 'city')) {
                $selects[] = 'stores.city';
            }
            if (Schema::hasColumn('stores', 'district')) {
                $selects[] = 'stores.district';
            }

            $row = DB::table('stores')
                ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
                ->where('stores.id', $scopeId)
                ->select($selects)
                ->first();

            return [
                'franchisee_id' => $row?->franchisee_id !== null ? (int) $row->franchisee_id : null,
                'franchisee_name' => $row?->franchisee_name !== null ? (string) $row->franchisee_name : null,
                'city' => isset($row?->city) ? (string) $row->city : null,
                'district' => isset($row?->district) ? (string) $row->district : null,
            ];
        }

        if ($scopeType === 'franchisee') {
            $storeCount = Schema::hasTable('stores')
                ? (int) DB::table('stores')->whereNull('deleted_at')->where('franchisee_id', $scopeId)->count()
                : 0;
            $activeStoreCount = Schema::hasTable('stores')
                ? (int) DB::table('stores')->whereNull('deleted_at')->where('franchisee_id', $scopeId)->where('status', 'active')->count()
                : 0;

            return [
                'store_count' => $storeCount,
                'active_store_count' => $activeStoreCount,
            ];
        }

        return [];
    }

    /**
     * @param array<string, mixed> $options
     * @return list<CarbonImmutable>
     */
    private function resolveDates(array $options): array
    {
        if (isset($options['date']) && is_string($options['date']) && $options['date'] !== '') {
            return [CarbonImmutable::parse($options['date'])->startOfDay()];
        }

        if (
            isset($options['from'], $options['to'])
            && is_string($options['from'])
            && is_string($options['to'])
            && $options['from'] !== ''
            && $options['to'] !== ''
        ) {
            $from = CarbonImmutable::parse($options['from'])->startOfDay();
            $to = CarbonImmutable::parse($options['to'])->startOfDay();
            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }

            $dates = [];
            for ($cursor = $from; $cursor->lte($to); $cursor = $cursor->addDay()) {
                $dates[] = $cursor;
            }

            return $dates;
        }

        return [CarbonImmutable::now()->subDay()->startOfDay()];
    }
}
