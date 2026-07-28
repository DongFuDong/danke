<?php

declare(strict_types=1);

namespace App\Modules\MerchantStore\Controller;

use App\Http\Controllers\Controller;
use App\Modules\PricingCenter\Application\Services\AdminPricingService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MerchantPricingController extends Controller
{
    public function __construct(
        private readonly AdminPricingService $adminPricingService,
    ) {
    }

    public function segmentPriceRules(int $categoryId): JsonResponse
    {
        $rule = $this->findRuleByCategoryId($categoryId);
        if ($rule === null) {
            return ApiResponse::success([
                'rule_id' => sprintf('category-%d-default', $categoryId),
                'rule_name' => '默认分时规则',
                'category_id' => $categoryId,
                'business_type' => 'general',
                'current_price' => 0,
                'deposit_amount' => 0,
                'minimum_charge_amount' => 0,
                'segments' => [],
            ]);
        }

        return ApiResponse::success($this->toSegmentPayload($this->adminPricingService->show((int) $rule['id'])));
    }

    public function updateSegmentPriceRules(Request $request, int $categoryId): JsonResponse
    {
        $rule = $this->findRuleByCategoryId($categoryId);
        if ($rule === null) {
            return ApiResponse::error(140404, 'segment price rule not found', 404);
        }

        $detail = $this->adminPricingService->show((int) $rule['id']);
        $segmentsInput = $request->input('segments', []);
        $normalizedSegments = [];
        foreach (is_array($segmentsInput) ? $segmentsInput : [] as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $normalizedSegments[] = [
                'start_time' => (string) ($item['start'] ?? $item['start_time'] ?? '00:00:00'),
                'end_time' => (string) ($item['end'] ?? $item['end_time'] ?? '23:59:59'),
                'duration_seconds' => (int) ($item['duration_seconds'] ?? 0),
                'hourly_price' => (string) ($item['price'] ?? $item['hourly_price'] ?? '0'),
                'price_per_second_cent' => (string) ($item['price_per_second_cent'] ?? 0),
                'deposit_amount' => (string) ($item['depositAmount'] ?? $item['deposit_amount'] ?? '0'),
                'minimum_charge_amount' => (string) ($item['minimumChargeAmount'] ?? $item['minimum_charge_amount'] ?? '0'),
                'minimum_charge_duration_seconds' => (int) ($item['minimumChargeDurationSeconds'] ?? $item['minimum_charge_duration_seconds'] ?? 0),
                'waiver_duration_minutes' => $item['waiver_duration_minutes'] ?? [],
                'sort_order' => (int) ($item['sort_order'] ?? $index),
                'meta' => $item['meta'] ?? [],
            ];
        }

        $updated = $this->adminPricingService->update((int) $rule['id'], [
            'price_rule' => $detail,
            'segments' => $normalizedSegments,
            'deposit_rules' => $detail['deposit_rules'] ?? [],
            'package_prices' => $detail['package_prices'] ?? [],
            'special_day_prices' => $detail['special_day_prices'] ?? [],
        ]);

        return ApiResponse::success($this->toSegmentPayload($updated), 'segment price rules updated');
    }

    public function packagePricePlans(int $storeId): JsonResponse
    {
        $items = [];
        if (Schema::hasTable('package_prices')) {
            $items = DB::table('package_prices')
                ->where('store_id', $storeId)
                ->whereNull('deleted_at')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id,
                    'plan_id' => (int) $row->id,
                    'title' => (string) $row->plan_name,
                    'plan_name' => (string) $row->plan_name,
                    'price' => (float) $row->sale_price,
                    'sale_price' => (string) $row->sale_price,
                    'duration_minutes' => (int) $row->duration_minutes,
                    'gift_minutes' => 0,
                    'enabled' => (bool) $row->enabled,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
                ->all();
        }

        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'current_page' => 1,
                'page_size' => count($items),
                'total' => count($items),
                'total_pages' => 1,
            ],
        ]);
    }

    public function updatePackagePricePlans(Request $request, int $storeId): JsonResponse
    {
        if (! Schema::hasTable('package_prices')) {
            return ApiResponse::success(['items' => []], 'package price plans updated');
        }

        $items = $request->input('items', $request->input('package_prices', []));
        if (! is_array($items)) {
            $items = [];
        }

        DB::table('package_prices')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->delete();

        $rows = [];
        $now = now();
        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $rows[] = [
                'legacy_store_price_id' => null,
                'scope_type' => 'store',
                'store_id' => $storeId,
                'category_id' => null,
                'room_id' => null,
                'business_type' => (string) ($item['business_type'] ?? 'general'),
                'plan_name' => (string) ($item['title'] ?? $item['plan_name'] ?? ('套餐 ' . ($index + 1))),
                'duration_minutes' => (int) ($item['durationMinutes'] ?? $item['duration_minutes'] ?? 60),
                'sale_price' => (string) ($item['price'] ?? $item['sale_price'] ?? '0'),
                'enabled' => (bool) ($item['enabled'] ?? true),
                'sort_order' => (int) ($item['sort_order'] ?? $index),
                'version' => 1,
                'effective_from' => null,
                'effective_to' => null,
                'meta' => json_encode(['updated_from' => 'merchant'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
        }

        if ($rows !== []) {
            DB::table('package_prices')->insert($rows);
        }

        return $this->packagePricePlans($storeId);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRuleByCategoryId(int $categoryId): ?array
    {
        if (! Schema::hasTable('price_rules')) {
            return null;
        }

        $row = DB::table('price_rules')
            ->where('category_id', $categoryId)
            ->whereNull('deleted_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * @param array<string, mixed> $detail
     * @return array<string, mixed>
     */
    private function toSegmentPayload(array $detail): array
    {
        $segments = [];
        foreach (is_array($detail['segments'] ?? null) ? $detail['segments'] : [] as $segment) {
            if (! is_array($segment)) {
                continue;
            }

            $segments[] = [
                'id' => (int) ($segment['id'] ?? 0),
                'start' => (string) ($segment['start_time'] ?? '00:00:00'),
                'end' => (string) ($segment['end_time'] ?? '23:59:59'),
                'price' => (float) ($segment['hourly_price'] ?? 0),
                'original_price' => (float) ($segment['hourly_price'] ?? 0),
                'deposit_amount' => (float) ($segment['deposit_amount'] ?? 0),
                'minimum_charge_amount' => (float) ($segment['minimum_charge_amount'] ?? 0),
                'minimum_charge_duration_seconds' => (int) ($segment['minimum_charge_duration_seconds'] ?? 0),
                'second_interval' => (int) ($segment['duration_seconds'] ?? 0),
            ];
        }

        $firstSegment = $segments[0] ?? [];

        return [
            'id' => (int) ($detail['id'] ?? 0),
            'rule_id' => (int) ($detail['id'] ?? 0),
            'rule_name' => (string) (($detail['rule_no'] ?? '') !== '' ? $detail['rule_no'] : '分时规则'),
            'business_type' => (string) ($detail['business_type'] ?? 'general'),
            'category_id' => (int) ($detail['category_id'] ?? 0),
            'current_price' => (float) ($firstSegment['price'] ?? 0),
            'deposit_amount' => (float) ($firstSegment['deposit_amount'] ?? 0),
            'minimum_charge_amount' => (float) ($firstSegment['minimum_charge_amount'] ?? 0),
            'segments' => $segments,
        ];
    }
}
