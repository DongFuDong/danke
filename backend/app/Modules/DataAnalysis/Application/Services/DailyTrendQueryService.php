<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DailyTrendQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function revenueTrend(
        int $days,
        ?CarbonImmutable $endDate = null,
        string $scopeType = 'platform',
        int $scopeId = 0,
    ): array
    {
        $days = max(1, min($days, 30));
        [$startDate, $resolvedEndDate] = $this->resolveWindow($days, $endDate);
        $series = $this->makeBuckets($startDate, $resolvedEndDate, [
            'payment_amount' => '0.00',
            'refund_amount' => '0.00',
            'net_amount' => '0.00',
        ]);

        $reportRows = collect();
        if (Schema::hasTable('daily_reports')) {
            $reportRows = DB::table('daily_reports')
                ->select(['stat_date', 'revenue_amount', 'refund_amount', 'net_revenue_amount'])
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->whereBetween('stat_date', [$startDate->format('Y-m-d'), $resolvedEndDate->format('Y-m-d')])
                ->get();

            foreach ($reportRows as $row) {
                $date = (string) $row->stat_date;
                $series[$date] = [
                    'date' => $date,
                    'payment_amount' => $this->formatAmount($row->revenue_amount ?? 0),
                    'refund_amount' => $this->formatAmount($row->refund_amount ?? 0),
                    'net_amount' => $this->formatAmount($row->net_revenue_amount ?? 0),
                ];
            }
        }

        if ($reportRows->isEmpty()) {
            $this->fillRevenueSeriesFromLiveData($series, $startDate, $resolvedEndDate, $scopeType, $scopeId);
        }

        return $this->wrapTrendResult($days, $startDate, $resolvedEndDate, $series, [
            ['key' => 'payment_amount', 'label' => 'Payment revenue'],
            ['key' => 'refund_amount', 'label' => 'Refund amount'],
            ['key' => 'net_amount', 'label' => 'Net revenue'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function orderTrend(
        int $days,
        ?CarbonImmutable $endDate = null,
        string $scopeType = 'platform',
        int $scopeId = 0,
    ): array
    {
        $days = max(1, min($days, 30));
        [$startDate, $resolvedEndDate] = $this->resolveWindow($days, $endDate);
        $series = $this->makeBuckets($startDate, $resolvedEndDate, [
            'created_orders' => 0,
            'paid_orders' => 0,
            'exception_orders' => 0,
        ]);

        $reportRows = collect();
        if (Schema::hasTable('daily_reports')) {
            $reportRows = DB::table('daily_reports')
                ->select(['stat_date', 'order_count', 'paid_order_count'])
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->whereBetween('stat_date', [$startDate->format('Y-m-d'), $resolvedEndDate->format('Y-m-d')])
                ->get();

            foreach ($reportRows as $row) {
                $date = (string) $row->stat_date;
                $series[$date]['created_orders'] = (int) ($row->order_count ?? 0);
                $series[$date]['paid_orders'] = (int) ($row->paid_order_count ?? 0);
            }
        }

        if ($reportRows->isEmpty()) {
            $this->fillOrderSeriesFromLiveData($series, $startDate, $resolvedEndDate, $scopeType, $scopeId);
        }

        if (Schema::hasTable('orders')) {
            $exceptionRows = DB::table('orders')
                ->selectRaw('DATE(updated_at) as stat_date, COUNT(*) as aggregate_count')
                ->where('status', 'EXCEPTION')
                ->whereBetween('updated_at', [$startDate->startOfDay(), $resolvedEndDate->endOfDay()])
                ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
                ->groupByRaw('DATE(updated_at)')
                ->get();

            foreach ($exceptionRows as $row) {
                $date = (string) $row->stat_date;
                if (isset($series[$date])) {
                    $series[$date]['exception_orders'] = (int) $row->aggregate_count;
                }
            }
        }

        return $this->wrapTrendResult($days, $startDate, $resolvedEndDate, $series, [
            ['key' => 'created_orders', 'label' => 'Created orders'],
            ['key' => 'paid_orders', 'label' => 'Paid orders'],
            ['key' => 'exception_orders', 'label' => 'Exception orders'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function wrapTrendResult(
        int $days,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        array $series,
        array $legend,
    ): array {
        return [
            'generated_at' => CarbonImmutable::now()->format(DATE_ATOM),
            'scope' => [
                'interval' => 'day',
                'days' => $days,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'legend' => $legend,
            'series' => array_values($series),
        ];
    }

    /**
     * @param array<string, int|string> $initial
     * @return array<string, array<string, int|string>>
     */
    private function makeBuckets(CarbonImmutable $startDate, CarbonImmutable $endDate, array $initial): array
    {
        $items = [];
        for ($cursor = $startDate; $cursor->lte($endDate); $cursor = $cursor->addDay()) {
            $date = $cursor->format('Y-m-d');
            $items[$date] = ['date' => $date] + $initial;
        }

        return $items;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolveWindow(int $days, ?CarbonImmutable $endDate = null): array
    {
        $resolvedEndDate = ($endDate ?? CarbonImmutable::now())->startOfDay();
        $startDate = $resolvedEndDate->subDays($days - 1);

        return [$startDate, $resolvedEndDate];
    }

    private function formatAmount(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @param array<string, array<string, int|string>> $series
     */
    private function fillRevenueSeriesFromLiveData(
        array &$series,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        string $scopeType,
        int $scopeId,
    ): void {
        if (Schema::hasTable('payment_transactions') && Schema::hasTable('orders')) {
            $paymentRows = DB::table('payment_transactions')
                ->join('orders', 'orders.order_no', '=', 'payment_transactions.order_no')
                ->selectRaw('DATE(payment_transactions.paid_at) as stat_date, SUM(payment_transactions.confirmed_amount) as aggregate_amount')
                ->where('payment_transactions.status', 'SUCCEEDED')
                ->whereBetween('payment_transactions.paid_at', [$startDate->startOfDay(), $endDate->endOfDay()])
                ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
                ->groupByRaw('DATE(payment_transactions.paid_at)')
                ->get();

            foreach ($paymentRows as $row) {
                $date = (string) $row->stat_date;
                if (! isset($series[$date])) {
                    continue;
                }

                $series[$date]['payment_amount'] = $this->formatAmount($row->aggregate_amount ?? 0);
            }
        }

        if (Schema::hasTable('refund_transactions') && Schema::hasTable('orders')) {
            $refundRows = DB::table('refund_transactions')
                ->join('orders', 'orders.order_no', '=', 'refund_transactions.order_no')
                ->selectRaw('DATE(refund_transactions.refunded_at) as stat_date, SUM(refund_transactions.confirmed_amount) as aggregate_amount')
                ->where('refund_transactions.status', 'SUCCEEDED')
                ->whereBetween('refund_transactions.refunded_at', [$startDate->startOfDay(), $endDate->endOfDay()])
                ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
                ->groupByRaw('DATE(refund_transactions.refunded_at)')
                ->get();

            foreach ($refundRows as $row) {
                $date = (string) $row->stat_date;
                if (! isset($series[$date])) {
                    continue;
                }

                $series[$date]['refund_amount'] = $this->formatAmount($row->aggregate_amount ?? 0);
            }
        }

        foreach ($series as $date => $item) {
            $series[$date]['net_amount'] = $this->formatAmount(
                (float) $item['payment_amount'] - (float) $item['refund_amount']
            );
        }
    }

    /**
     * @param array<string, array<string, int|string>> $series
     */
    private function fillOrderSeriesFromLiveData(
        array &$series,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        string $scopeType,
        int $scopeId,
    ): void {
        if (! Schema::hasTable('orders')) {
            return;
        }

        $createdRows = DB::table('orders')
            ->selectRaw('DATE(ordered_at) as stat_date, COUNT(*) as aggregate_count')
            ->whereNotNull('ordered_at')
            ->whereBetween('ordered_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
            ->groupByRaw('DATE(ordered_at)')
            ->get();

        foreach ($createdRows as $row) {
            $date = (string) $row->stat_date;
            if (isset($series[$date])) {
                $series[$date]['created_orders'] = (int) $row->aggregate_count;
            }
        }

        $paidRows = DB::table('orders')
            ->selectRaw('DATE(paid_at) as stat_date, COUNT(*) as aggregate_count')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->tap(fn (Builder $query) => $this->applyScopeToOrders($query, $scopeType, $scopeId))
            ->groupByRaw('DATE(paid_at)')
            ->get();

        foreach ($paidRows as $row) {
            $date = (string) $row->stat_date;
            if (isset($series[$date])) {
                $series[$date]['paid_orders'] = (int) $row->aggregate_count;
            }
        }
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
}
