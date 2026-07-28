<?php

declare(strict_types=1);

namespace App\Modules\MerchantStatistic\Controller;

use App\Http\Controllers\Controller;
use App\Modules\DataAnalysis\Application\Services\DailyTrendQueryService;
use App\Shared\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MerchantStatisticController extends Controller
{
    public function __construct(
        private readonly DailyTrendQueryService $dailyTrendQueryService,
    ) {
    }

    public function indexTotals(Request $request): JsonResponse
    {
        $storeId = (int) ($request->query('store_id') ?? $request->attributes->get('current_store_id') ?? $request->header('X-Store-Id') ?? 0);

        return ApiResponse::success($this->buildSummary($storeId));
    }

    public function reportDaily(Request $request): JsonResponse
    {
        $storeId = (int) ($request->query('store_id') ?? $request->attributes->get('current_store_id') ?? $request->header('X-Store-Id') ?? 0);
        $days = $this->resolveDays(
            (string) $request->query('start_date', ''),
            (string) $request->query('end_date', '')
        );
        $trend = $this->dailyTrendQueryService->revenueTrend($days, CarbonImmutable::now(), 'store', $storeId);
        $series = is_array($trend['series'] ?? null) ? $trend['series'] : [];

        return ApiResponse::success([
            'items' => $series,
            'series' => $series,
            'total_money' => array_sum(array_map(static fn (array $item): float => (float) ($item['payment_amount'] ?? 0), $series)),
            'total_withdraw_money' => 0,
        ]);
    }

    public function reportDailyDetailSummary(Request $request): JsonResponse
    {
        $storeId = (int) ($request->query('store_id') ?? $request->attributes->get('current_store_id') ?? $request->header('X-Store-Id') ?? 0);

        return ApiResponse::success($this->buildSummary($storeId));
    }

    public function reportDailyDetailRoomSummary(Request $request): JsonResponse
    {
        $storeId = (int) ($request->query('store_id') ?? $request->attributes->get('current_store_id') ?? $request->header('X-Store-Id') ?? 0);

        return ApiResponse::success([
            'items' => $this->roomSummary($storeId),
            'rooms' => $this->roomSummary($storeId),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummary(int $storeId): array
    {
        if (! Schema::hasTable('orders')) {
            return [
                'total_money' => 0,
                'total_withdraw_money' => 0,
                'total_order_num' => 0,
                'total_pay_money' => 0,
            ];
        }

        $query = DB::table('orders')->where('store_id', $storeId);

        return [
            'total_money' => (float) ($query->sum('pay_amount') ?: 0),
            'total_withdraw_money' => 0,
            'total_order_num' => (int) $query->count(),
            'total_pay_money' => (float) ($query->sum('pay_amount') ?: 0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function roomSummary(int $storeId): array
    {
        if (! Schema::hasTable('rooms')) {
            return [];
        }

        return DB::table('rooms')
            ->leftJoin('orders', 'orders.room_id', '=', 'rooms.id')
            ->where('rooms.store_id', $storeId)
            ->whereNull('rooms.deleted_at')
            ->groupBy('rooms.id', 'rooms.name')
            ->orderByDesc(DB::raw('COUNT(orders.id)'))
            ->limit(10)
            ->get([
                'rooms.id',
                'rooms.name',
                DB::raw('COUNT(orders.id) as order_count'),
                DB::raw('COALESCE(SUM(orders.pay_amount), 0) as amount'),
            ])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'room_id' => (int) $row->id,
                'room_name' => (string) $row->name,
                'order_count' => (int) $row->order_count,
                'amount' => (float) $row->amount,
            ])
            ->values()
            ->all();
    }

    private function resolveDays(string $startDate, string $endDate): int
    {
        if ($startDate === '' || $endDate === '') {
            return 1;
        }

        try {
            $start = CarbonImmutable::parse($startDate);
            $end = CarbonImmutable::parse($endDate);
        } catch (\Throwable) {
            return 1;
        }

        return max(1, $start->diffInDays($end) + 1);
    }
}
