<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use App\Modules\Settlement\Domain\Enums\WithdrawalStatus;
use App\Shared\Support\LegacyAdminPreviewRepository;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardService
{
    public function __construct(
        private readonly DailyTrendQueryService $dailyTrendQueryService,
        private readonly ?LegacyAdminPreviewRepository $legacyAdminPreviewRepository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->dashboardOverview($filters);
        }

        [$startAt, $endAt] = $this->resolveDayWindow($filters);
        [$scopeType, $scopeId] = $this->resolveScope($filters);

        $todayOrderCount = $this->tableExists('orders')
            ? $this->scopedOrdersQuery($scopeType, $scopeId)
                ->whereBetween('ordered_at', [$startAt, $endAt])
                ->count()
            : 0;

        $todayRevenue = ($this->tableExists('payment_transactions') && $this->tableExists('orders'))
            ? $this->formatAmount(
                DB::table('payment_transactions')
                    ->join('orders', 'orders.order_no', '=', 'payment_transactions.order_no')
                    ->where('payment_transactions.status', 'SUCCEEDED')
                    ->whereNotNull('payment_transactions.order_no')
                    ->whereBetween('payment_transactions.paid_at', [$startAt, $endAt])
                    ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId, 'orders'))
                    ->sum('payment_transactions.confirmed_amount')
            )
            : '0.00';

        $todayRefundAmount = ($this->tableExists('refund_transactions') && $this->tableExists('orders'))
            ? $this->formatAmount(
                DB::table('refund_transactions')
                    ->join('orders', 'orders.order_no', '=', 'refund_transactions.order_no')
                    ->where('refund_transactions.status', 'SUCCEEDED')
                    ->whereBetween('refund_transactions.refunded_at', [$startAt, $endAt])
                    ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId, 'orders'))
                    ->sum('refund_transactions.confirmed_amount')
            )
            : '0.00';

        $roomStateSummary = $this->roomStateSummary($scopeType, $scopeId);
        $deviceSummary = $this->deviceSummary($scopeType, $scopeId);

        $summary = [
            'today_order_count' => $todayOrderCount,
            'today_revenue_amount' => $todayRevenue,
            'today_refund_amount' => $todayRefundAmount,
            'in_use_room_count' => $roomStateSummary['in_use_room_count'],
            'idle_room_count' => $roomStateSummary['idle_room_count'],
            'wait_clean_room_count' => $roomStateSummary['wait_clean_room_count'],
            'device_online_rate' => $deviceSummary['device_online_rate'],
            'exception_order_count' => $this->countOrdersByStatus('EXCEPTION', $scopeType, $scopeId),
            'pending_withdraw_count' => $this->pendingWithdrawCount($scopeType, $scopeId),
            'pending_refund_count' => $this->pendingRefundCount($scopeType, $scopeId),
        ];

        return [
            'generated_at' => CarbonImmutable::now()->format(DATE_ATOM),
            'scope' => [
                'date' => $startAt->format('Y-m-d'),
                'start_at' => $startAt->format('Y-m-d H:i:s'),
                'end_at' => $endAt->format('Y-m-d H:i:s'),
                'franchisee_id' => $scopeType === 'franchisee' ? $scopeId : (isset($filters['franchisee_id']) ? (int) $filters['franchisee_id'] : null),
                'store_id' => $scopeType === 'store' ? $scopeId : (isset($filters['store_id']) ? (int) $filters['store_id'] : null),
            ],
            'summary' => $summary,
            'cards' => [
                $this->makeMetricCard('today_order_count', 'Today orders', $summary['today_order_count'], 'count'),
                $this->makeMetricCard('today_revenue_amount', 'Today revenue', $summary['today_revenue_amount'], 'CNY'),
                $this->makeMetricCard('today_refund_amount', 'Today refunds', $summary['today_refund_amount'], 'CNY'),
                $this->makeMetricCard('in_use_room_count', 'Rooms in use', $summary['in_use_room_count'], 'count'),
                $this->makeMetricCard('idle_room_count', 'Idle rooms', $summary['idle_room_count'], 'count'),
                $this->makeMetricCard('wait_clean_room_count', 'Wait clean rooms', $summary['wait_clean_room_count'], 'count'),
                $this->makeMetricCard('device_online_rate', 'Device online rate', $summary['device_online_rate'], '%'),
                $this->makeMetricCard('exception_order_count', 'Exception orders', $summary['exception_order_count'], 'count'),
                $this->makeMetricCard('pending_withdraw_count', 'Pending withdrawals', $summary['pending_withdraw_count'], 'count'),
                $this->makeMetricCard('pending_refund_count', 'Pending refunds', $summary['pending_refund_count'], 'count'),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function revenueTrend(array $filters = []): array
    {
        $days = $this->resolveTrendDays($filters);

        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->dashboardRevenueTrend($days);
        }

        [$scopeType, $scopeId] = $this->resolveScope($filters);
        $endDate = isset($filters['date']) && is_string($filters['date']) && $filters['date'] !== ''
            ? CarbonImmutable::parse($filters['date'])->startOfDay()
            : null;

        return $this->dailyTrendQueryService->revenueTrend($days, $endDate, $scopeType, $scopeId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function orderTrend(array $filters = []): array
    {
        $days = $this->resolveTrendDays($filters);

        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->dashboardOrderTrend($days);
        }

        [$scopeType, $scopeId] = $this->resolveScope($filters);
        $endDate = isset($filters['date']) && is_string($filters['date']) && $filters['date'] !== ''
            ? CarbonImmutable::parse($filters['date'])->startOfDay()
            : null;

        return $this->dailyTrendQueryService->orderTrend($days, $endDate, $scopeType, $scopeId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function alerts(array $filters = []): array
    {
        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->dashboardAlerts($filters);
        }

        [$scopeType, $scopeId] = $this->resolveScope($filters);
        $deviceSummary = $this->deviceSummary($scopeType, $scopeId);
        $items = [
            $this->makeAlertItem(
                code: 'exception_orders',
                label: 'Exception orders',
                count: $this->countOrdersByStatus('EXCEPTION', $scopeType, $scopeId),
                target: ['module' => 'orders', 'query' => array_merge(['status' => 'EXCEPTION'], $this->scopeQuery($scopeType, $scopeId))]
            ),
            $this->makeAlertItem(
                code: 'offline_devices',
                label: 'Offline devices',
                count: $deviceSummary['offline_device_count'],
                target: ['module' => 'devices', 'query' => array_merge(['online_status' => 'offline'], $this->scopeQuery($scopeType, $scopeId))]
            ),
            $this->makeAlertItem(
                code: 'pending_review_withdrawals',
                label: 'Pending review withdrawals',
                count: $this->countWithdrawByStatuses([WithdrawalStatus::PENDING_REVIEW->value], $scopeType, $scopeId),
                target: ['module' => 'withdrawals', 'query' => ['status' => WithdrawalStatus::PENDING_REVIEW->value]]
            ),
            $this->makeAlertItem(
                code: 'pending_refunds',
                label: 'Pending refunds',
                count: $this->pendingRefundCount($scopeType, $scopeId),
                target: ['module' => 'refunds', 'query' => ['status' => $this->pendingRefundStatuses()]]
            ),
        ];

        return [
            'generated_at' => CarbonImmutable::now()->format(DATE_ATOM),
            'summary' => [
                'total_alert_count' => array_sum(array_map(static fn (array $item): int => $item['count'], $items)),
                'active_alert_types' => count(array_filter($items, static fn (array $item): bool => $item['count'] > 0)),
            ],
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolveDayWindow(array $filters): array
    {
        $date = isset($filters['date']) && is_string($filters['date']) && $filters['date'] !== ''
            ? CarbonImmutable::parse($filters['date'])
            : CarbonImmutable::now();

        return [$date->startOfDay(), $date->endOfDay()];
    }

    private function resolveTrendDays(array $filters): int
    {
        $days = isset($filters['days']) && is_numeric($filters['days']) ? (int) $filters['days'] : 7;

        return max(1, min($days, 30));
    }

    /**
     * @return array{in_use_room_count:int,idle_room_count:int,wait_clean_room_count:int}
     */
    private function roomStateSummary(string $scopeType = 'platform', int $scopeId = 0): array
    {
        if (! $this->tableExists('rooms') || ! $this->tableExists('room_status_projections')) {
            return [
                'in_use_room_count' => 0,
                'idle_room_count' => 0,
                'wait_clean_room_count' => 0,
            ];
        }

        $rows = DB::table('rooms')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->whereNull('rooms.deleted_at')
            ->where('rooms.enabled_flag', 1)
            ->where('rooms.status', 'published')
            ->tap(fn (Builder $query) => $this->applyScopeToRooms($query, $scopeType, $scopeId, 'rooms'))
            ->selectRaw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state, COUNT(*) as aggregate_count")
            ->groupByRaw("COALESCE(room_status_projections.current_state, 'IDLE')")
            ->get();

        return [
            'in_use_room_count' => $this->extractGroupedCount($rows, 'IN_USE'),
            'idle_room_count' => $this->extractGroupedCount($rows, 'IDLE'),
            'wait_clean_room_count' => $this->extractGroupedCount($rows, 'WAIT_CLEAN'),
        ];
    }

    /**
     * @return array{total_device_count:int,online_device_count:int,offline_device_count:int,device_online_rate:string}
     */
    private function deviceSummary(string $scopeType = 'platform', int $scopeId = 0): array
    {
        if (! $this->tableExists('devices')) {
            return [
                'total_device_count' => 0,
                'online_device_count' => 0,
                'offline_device_count' => 0,
                'device_online_rate' => '0.00',
            ];
        }

        $total = DB::table('devices')
            ->where('status', 'active')
            ->tap(fn (Builder $query) => $this->applyScopeToDevices($query, $scopeType, $scopeId))
            ->count();
        $online = DB::table('devices')
            ->where('status', 'active')
            ->where('online_status', 'online')
            ->tap(fn (Builder $query) => $this->applyScopeToDevices($query, $scopeType, $scopeId))
            ->count();
        $offline = DB::table('devices')
            ->where('status', 'active')
            ->where('online_status', 'offline')
            ->tap(fn (Builder $query) => $this->applyScopeToDevices($query, $scopeType, $scopeId))
            ->count();

        return [
            'total_device_count' => $total,
            'online_device_count' => $online,
            'offline_device_count' => $offline,
            'device_online_rate' => $total > 0
                ? number_format(($online / $total) * 100, 2, '.', '')
                : '0.00',
        ];
    }

    private function countOrdersByStatus(string $status, string $scopeType = 'platform', int $scopeId = 0): int
    {
        if (! $this->tableExists('orders')) {
            return 0;
        }

        return $this->scopedOrdersQuery($scopeType, $scopeId)->where('status', $status)->count();
    }

    private function pendingWithdrawCount(string $scopeType = 'platform', int $scopeId = 0): int
    {
        return $this->countWithdrawByStatuses([
            WithdrawalStatus::PENDING_REVIEW->value,
            WithdrawalStatus::APPROVED->value,
            WithdrawalStatus::PAYING->value,
            WithdrawalStatus::PAYOUT_FAILED->value,
        ], $scopeType, $scopeId);
    }

    /**
     * @param list<string> $statuses
     */
    private function countWithdrawByStatuses(array $statuses, string $scopeType = 'platform', int $scopeId = 0): int
    {
        if (! $this->tableExists('withdraw_requests')) {
            return 0;
        }

        $query = DB::table('withdraw_requests')->whereIn('status', $statuses);

        if ($scopeType === 'franchisee') {
            $query->where('franchisee_id', $scopeId);
        } elseif ($scopeType === 'store') {
            return 0;
        }

        return $query->count();
    }

    private function pendingRefundCount(string $scopeType = 'platform', int $scopeId = 0): int
    {
        if (! $this->tableExists('refund_orders')) {
            return 0;
        }

        $query = DB::table('refund_orders')->whereIn('refund_orders.status', $this->pendingRefundStatuses());

        if (($scopeType === 'store' || $scopeType === 'franchisee') && $this->tableExists('orders')) {
            $query->join('orders', 'orders.order_no', '=', 'refund_orders.business_order_no');
            $this->applyScopeToOrders($query, $scopeType, $scopeId, 'orders');
        }

        return $query->count();
    }

    /**
     * @return list<string>
     */
    private function pendingRefundStatuses(): array
    {
        return [
            RefundStatus::PENDING_REQUEST->value,
            RefundStatus::PENDING_REVIEW->value,
            RefundStatus::APPROVED->value,
            RefundStatus::PROCESSING->value,
            RefundStatus::PARTIALLY_SUCCEEDED->value,
            RefundStatus::FAILED->value,
            RefundStatus::MANUAL_PROCESSING->value,
        ];
    }

    /**
     * @param iterable<object> $rows
     */
    private function extractGroupedCount(iterable $rows, string $state): int
    {
        foreach ($rows as $row) {
            if ((string) $row->current_state === $state) {
                return (int) $row->aggregate_count;
            }
        }

        return 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function makeMetricCard(string $key, string $label, int|string $value, string $unit): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'unit' => $unit,
        ];
    }

    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    private function makeAlertItem(string $code, string $label, int $count, array $target): array
    {
        return [
            'code' => $code,
            'label' => $label,
            'count' => $count,
            'level' => $count > 0 ? 'warning' : 'normal',
            'has_items' => $count > 0,
            'target' => $target,
        ];
    }

    private function formatAmount(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function tableExists(string $table): bool
    {
        return Schema::hasTable($table);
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

    private function scopedOrdersQuery(string $scopeType, int $scopeId): Builder
    {
        $query = DB::table('orders');
        $this->applyScopeToOrders($query, $scopeType, $scopeId);

        return $query;
    }

    private function applyScopeToOrders(Builder $query, string $scopeType, int $scopeId, string $ordersTable = 'orders'): void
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

    private function applyScopeToRooms(Builder $query, string $scopeType, int $scopeId, string $roomsTable = 'rooms'): void
    {
        if ($scopeType === 'store') {
            $query->where($roomsTable.'.store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn($roomsTable.'.store_id', $storeIds);
        }
    }

    private function applyScopeToDevices(Builder $query, string $scopeType, int $scopeId, string $devicesTable = 'devices'): void
    {
        if ($scopeType === 'store') {
            $query->where($devicesTable.'.store_id', $scopeId);

            return;
        }

        if ($scopeType === 'franchisee') {
            $storeIds = $this->resolveStoreIdsForFranchisee($scopeId);
            if ($storeIds === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn($devicesTable.'.store_id', $storeIds);
        }
    }

    /**
     * @return list<int>
     */
    private function resolveStoreIdsForFranchisee(int $franchiseeId): array
    {
        if (! $this->tableExists('stores')) {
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

    private function shouldUseLegacyPreview(): bool
    {
        return $this->legacyPreview()->hasLegacyStoreData()
            && (
                ! $this->tableExists('stores')
                || ! $this->tableExists('orders')
                || (
                    DB::table('stores')->count() === 0
                    && DB::table('orders')->count() === 0
                )
            );
    }

    private function legacyPreview(): LegacyAdminPreviewRepository
    {
        return $this->legacyAdminPreviewRepository ?? app(LegacyAdminPreviewRepository::class);
    }
}
