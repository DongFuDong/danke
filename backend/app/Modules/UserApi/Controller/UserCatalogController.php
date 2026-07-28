<?php

declare(strict_types=1);

namespace App\Modules\UserApi\Controller;

use App\Http\Controllers\Controller;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserCatalogController extends Controller
{
    public function stores(Request $request): JsonResponse
    {
        $query = DB::table('stores')
            ->leftJoin('store_profiles', function ($join): void {
                $join->on('store_profiles.store_id', '=', 'stores.id')
                    ->whereNull('store_profiles.deleted_at');
            })
            ->leftJoin('store_images', function ($join): void {
                $join->on('store_images.store_id', '=', 'stores.id')
                    ->whereNull('store_images.deleted_at');
            })
            ->whereNull('stores.deleted_at')
            ->select([
                'stores.id',
                'stores.name',
                'stores.open_status',
                'stores.status',
                'stores.primary_business_type',
                'stores.contact_mobile',
                'store_profiles.address_line',
                'store_profiles.notice',
                'store_profiles.description',
                DB::raw('MIN(store_images.image_url) as cover_url'),
            ])
            ->groupBy([
                'stores.id',
                'stores.name',
                'stores.open_status',
                'stores.status',
                'stores.primary_business_type',
                'stores.contact_mobile',
                'store_profiles.address_line',
                'store_profiles.notice',
                'store_profiles.description',
            ])
            ->orderByDesc('stores.id');

        $keyword = trim((string) $request->query('keyword', ''));
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder
                    ->where('stores.name', 'like', '%' . $keyword . '%')
                    ->orWhere('store_profiles.address_line', 'like', '%' . $keyword . '%');
            });
        }

        $items = $query->limit(50)->get()->map(function ($row): array {
            $cover = $this->normalizeImageUrl((string) ($row->cover_url ?? ''));

            return [
                'id' => (int) $row->id,
                'store_id' => (int) $row->id,
                'store_name' => (string) $row->name,
                'name' => (string) $row->name,
                'address' => $row->address_line,
                'business_status' => strtoupper((string) $row->open_status),
                'effective_status' => strtoupper((string) $row->open_status),
                'manual_status' => (string) $row->status,
                'cover' => $cover !== '' ? $cover : null,
                'pics' => $cover !== '' ? [$cover] : [],
                'map_pics' => [],
                'images' => $cover !== '' ? [[
                    'id' => null,
                    'url' => $cover,
                    'type' => 'cover',
                    'sort' => 0,
                    'is_cover' => true,
                ]] : [],
                'wifi_name' => null,
                'wifi_password' => null,
                'distance' => 0,
                'distance_text' => null,
                'auth_list' => [],
                'notice' => $row->notice,
                'description' => $row->description,
                'business_type' => (string) $row->primary_business_type,
                'contact_mobile' => $row->contact_mobile,
            ];
        })->values()->all();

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

    public function storeDetail(int $storeId): JsonResponse
    {
        $store = DB::table('stores')
            ->leftJoin('store_profiles', function ($join): void {
                $join->on('store_profiles.store_id', '=', 'stores.id')
                    ->whereNull('store_profiles.deleted_at');
            })
            ->where('stores.id', $storeId)
            ->whereNull('stores.deleted_at')
            ->select([
                'stores.id',
                'stores.name',
                'stores.open_status',
                'stores.status',
                'stores.primary_business_type',
                'stores.contact_mobile',
                'store_profiles.address_line',
                'store_profiles.notice',
                'store_profiles.description',
                'store_profiles.service_phone',
            ])
            ->first();

        if ($store === null) {
            return ApiResponse::error(
                code: 140404,
                message: 'store not found',
                status: 404,
            );
        }

        $images = DB::table('store_images')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'url' => $this->normalizeImageUrl((string) $row->image_url),
                'type' => (string) $row->image_type,
                'sort' => (int) $row->sort_order,
                'is_cover' => (bool) $row->is_primary,
            ])
            ->values()
            ->all();

        $cover = '';
        foreach ($images as $image) {
            if (($image['is_cover'] ?? false) === true) {
                $cover = (string) $image['url'];
                break;
            }
        }
        if ($cover === '' && $images !== []) {
            $cover = (string) ($images[0]['url'] ?? '');
        }

        return ApiResponse::success([
            'id' => (int) $store->id,
            'store_id' => (int) $store->id,
            'store_name' => (string) $store->name,
            'name' => (string) $store->name,
            'address' => $store->address_line,
            'business_status' => strtoupper((string) $store->open_status),
            'effective_status' => strtoupper((string) $store->open_status),
            'manual_status' => (string) $store->status,
            'cover' => $cover !== '' ? $cover : null,
            'pics' => array_values(array_filter(array_map(
                static fn (array $image): string => (string) ($image['url'] ?? ''),
                $images
            ))),
            'map_pics' => [],
            'images' => $images,
            'wifi_name' => null,
            'wifi_password' => null,
            'distance' => 0,
            'distance_text' => null,
            'auth_list' => [],
            'notice' => $store->notice,
            'description' => $store->description,
            'business_type' => (string) $store->primary_business_type,
            'contact_mobile' => $store->contact_mobile,
            'service_phone' => $store->service_phone,
        ]);
    }

    public function validateBusinessHours(int $storeId, Request $request): JsonResponse
    {
        $occurredAt = (string) ($request->query('occurred_at') ?: $request->query('start_at') ?: now()->format('Y-m-d H:i:s'));
        $businessType = (string) ($request->query('business_type') ?: 'general');

        return ApiResponse::success([
            'valid' => true,
            'is_open' => true,
            'store_id' => $storeId,
            'business_type' => $businessType,
            'occurred_at' => $occurredAt,
            'reason' => null,
            'next_open_at' => null,
        ]);
    }

    public function rooms(int $storeId, Request $request): JsonResponse
    {
        $query = DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->leftJoin('room_images', function ($join): void {
                $join->on('room_images.room_id', '=', 'rooms.id')
                    ->whereNull('room_images.deleted_at');
            })
            ->where('rooms.store_id', $storeId)
            ->whereNull('rooms.deleted_at')
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.room_type_id',
                'rooms.name',
                'rooms.code',
                'rooms.enabled_flag',
                'room_types.name as room_type_name',
                'room_types.business_type',
                'room_types.display_meta',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
                DB::raw('MIN(room_images.image_url) as cover_url'),
            ])
            ->groupBy([
                'rooms.id',
                'rooms.store_id',
                'rooms.room_type_id',
                'rooms.name',
                'rooms.code',
                'rooms.enabled_flag',
                'room_types.name',
                'room_types.business_type',
                'room_types.display_meta',
                'room_status_projections.current_state',
            ])
            ->orderBy('rooms.sort')
            ->orderBy('rooms.id');

        $categoryId = (int) $request->query('category_id', 0);
        if ($categoryId > 0) {
            $query->where('rooms.room_type_id', $categoryId);
        }

        $items = $query->get()->map(function ($row): array {
            $meta = json_decode((string) ($row->display_meta ?? '{}'), true);
            $basePrice = is_array($meta) ? (float) ($meta['legacy_base_price'] ?? 0) : 0.0;
            $deposit = is_array($meta) ? (float) ($meta['legacy_yajin'] ?? 0) : 0.0;
            $cover = $this->normalizeImageUrl((string) ($row->cover_url ?? ''));
            $state = strtoupper((string) $row->current_state);

            return [
                'id' => (int) $row->id,
                'room_id' => (int) $row->id,
                'store_id' => (int) $row->store_id,
                'room_name' => (string) $row->name,
                'carport_name' => (string) $row->name,
                'room_state' => $this->mapRoomState($state),
                'category_id' => (int) $row->room_type_id,
                'category_name' => (string) ($row->room_type_name ?: '默认房型'),
                'cate_name' => (string) ($row->room_type_name ?: '默认房型'),
                'business_type' => (string) ($row->business_type ?: 'general'),
                'features' => [],
                'cover' => $cover !== '' ? $cover : null,
                'gallery' => $cover !== '' ? [$cover] : [],
                'current_price' => $basePrice,
                'deposit_amount' => $deposit,
                'minimum_charge_amount' => $basePrice,
                'segment_price_rules' => [[
                    'id' => 'legacy-room-type-' . (int) $row->room_type_id,
                    'rule_id' => 'legacy-room-type-' . (int) $row->room_type_id,
                    'rule_name' => (string) ($row->room_type_name ?: '默认规则'),
                    'business_type' => (string) ($row->business_type ?: 'general'),
                    'category_id' => (int) $row->room_type_id,
                    'current_price' => $basePrice,
                    'deposit_amount' => $deposit,
                    'minimum_charge_amount' => $basePrice,
                    'segments' => [[
                        'id' => 'segment-' . (int) $row->room_type_id,
                        'start' => '00:00:00',
                        'end' => '23:59:59',
                        'price' => $basePrice,
                        'original_price' => $basePrice,
                        'deposit_amount' => $deposit,
                        'minimum_charge_amount' => $basePrice,
                        'minimum_charge_duration_seconds' => 3600,
                        'second_interval' => 0,
                    ]],
                ]],
                'package_price_plans' => [],
                'reservation_slots' => [],
            ];
        })->values()->all();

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

    public function roomCategories(int $storeId): JsonResponse
    {
        $items = DB::table('room_types')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(function ($row) use ($storeId): array {
                $roomCount = (int) DB::table('rooms')
                    ->where('store_id', $storeId)
                    ->where('room_type_id', $row->id)
                    ->whereNull('deleted_at')
                    ->count();

                return [
                    'id' => (int) $row->id,
                    'category_id' => (int) $row->id,
                    'category_name' => (string) $row->name,
                    'cate_name' => (string) $row->name,
                    'room_type' => (string) $row->business_type,
                    'room_count' => $roomCount,
                    'available_room_count' => $roomCount,
                    'business_type' => (string) $row->business_type,
                ];
            })
            ->values()
            ->all();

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

    public function roomDetail(int $roomId): JsonResponse
    {
        $row = DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->where('rooms.id', $roomId)
            ->whereNull('rooms.deleted_at')
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.room_type_id',
                'rooms.name',
                'room_types.name as room_type_name',
                'room_types.business_type',
                'room_types.display_meta',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
            ])
            ->first();

        if ($row === null) {
            return ApiResponse::error(
                code: 140404,
                message: 'room not found',
                status: 404,
            );
        }

        $images = DB::table('room_images')
            ->where('room_id', $roomId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($image): string => $this->normalizeImageUrl((string) $image->image_url))
            ->filter()
            ->values()
            ->all();

        $meta = json_decode((string) ($row->display_meta ?? '{}'), true);
        $basePrice = is_array($meta) ? (float) ($meta['legacy_base_price'] ?? 0) : 0.0;
        $deposit = is_array($meta) ? (float) ($meta['legacy_yajin'] ?? 0) : 0.0;
        $state = strtoupper((string) $row->current_state);

        return ApiResponse::success([
            'id' => (int) $row->id,
            'room_id' => (int) $row->id,
            'store_id' => (int) $row->store_id,
            'room_name' => (string) $row->name,
            'carport_name' => (string) $row->name,
            'room_state' => $this->mapRoomState($state),
            'category_id' => (int) $row->room_type_id,
            'category_name' => (string) ($row->room_type_name ?: '默认房型'),
            'cate_name' => (string) ($row->room_type_name ?: '默认房型'),
            'business_type' => (string) ($row->business_type ?: 'general'),
            'features' => [],
            'cover' => $images[0] ?? null,
            'gallery' => $images,
            'current_price' => $basePrice,
            'deposit_amount' => $deposit,
            'minimum_charge_amount' => $basePrice,
            'segment_price_rules' => [[
                'id' => 'legacy-room-type-' . (int) $row->room_type_id,
                'rule_id' => 'legacy-room-type-' . (int) $row->room_type_id,
                'rule_name' => (string) ($row->room_type_name ?: '默认规则'),
                'business_type' => (string) ($row->business_type ?: 'general'),
                'category_id' => (int) $row->room_type_id,
                'current_price' => $basePrice,
                'deposit_amount' => $deposit,
                'minimum_charge_amount' => $basePrice,
                'segments' => [[
                    'id' => 'segment-' . (int) $row->room_type_id,
                    'start' => '00:00:00',
                    'end' => '23:59:59',
                    'price' => $basePrice,
                    'original_price' => $basePrice,
                    'deposit_amount' => $deposit,
                    'minimum_charge_amount' => $basePrice,
                    'minimum_charge_duration_seconds' => 3600,
                    'second_interval' => 0,
                ]],
            ]],
            'package_price_plans' => [],
            'reservation_slots' => [],
        ]);
    }

    public function packagePricePlans(int $storeId): JsonResponse
    {
        $items = DB::connection('legacy_mysql')
            ->table('hy_store_price')
            ->where('store_id', $this->resolveLegacyStoreId($storeId))
            ->where('status', 1)
            ->orderBy('id')
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'plan_id' => (int) $row->id,
                'title' => (string) ($row->plan_name ?: ('套餐#' . $row->id)),
                'price' => (float) $row->plan_price,
                'duration_minutes' => (int) $row->plan_time,
                'gift_minutes' => 0,
            ])
            ->values()
            ->all();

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

    public function pricePreview(int $roomId, Request $request): JsonResponse
    {
        $room = DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->where('rooms.id', $roomId)
            ->whereNull('rooms.deleted_at')
            ->select([
                'rooms.id',
                'rooms.room_type_id',
                'rooms.store_id',
                'room_types.name as room_type_name',
                'room_types.display_meta',
            ])
            ->first();

        if ($room === null) {
            return ApiResponse::error(
                code: 140404,
                message: 'room not found',
                status: 404,
            );
        }

        $meta = json_decode((string) ($room->display_meta ?? '{}'), true);
        $basePrice = is_array($meta) ? max(0.01, (float) ($meta['legacy_base_price'] ?? 0)) : 0.01;
        $deposit = is_array($meta) ? (float) ($meta['legacy_yajin'] ?? 0) : 0.0;
        $durationMinutes = max(1, (int) $request->query('duration_minutes', 60));
        $totalAmount = round(($basePrice * max(1, $durationMinutes) / 60), 2);

        return ApiResponse::success([
            'id' => 'legacy-room-type-' . (int) $room->room_type_id,
            'rule_id' => 'legacy-room-type-' . (int) $room->room_type_id,
            'rule_name' => (string) ($room->room_type_name ?: '默认规则'),
            'business_type' => 'general',
            'category_id' => (int) $room->room_type_id,
            'current_price' => $basePrice,
            'deposit_amount' => $deposit,
            'minimum_charge_amount' => $basePrice,
            'segments' => [[
                'id' => 'segment-' . (int) $room->room_type_id,
                'start' => '00:00:00',
                'end' => '23:59:59',
                'price' => $basePrice,
                'original_price' => $basePrice,
                'deposit_amount' => $deposit,
                'minimum_charge_amount' => $basePrice,
                'minimum_charge_duration_seconds' => 3600,
                'second_interval' => 0,
            ]],
            'price_breakdown' => [
                'duration_minutes' => $durationMinutes,
                'base_amount' => number_format($totalAmount, 2, '.', ''),
                'payable_amount' => number_format($totalAmount, 2, '.', ''),
            ],
        ]);
    }

    private function normalizeImageUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        $baseUrl = rtrim((string) config('app.url', ''), '/');
        $path = str_starts_with($url, '/') ? $url : '/' . $url;

        return $baseUrl !== '' ? $baseUrl . $path : $path;
    }

    private function mapRoomState(string $state): string
    {
        return match ($state) {
            'IN_USE' => 'in_use',
            'MAINTENANCE' => 'maintenance',
            'LOCKED' => 'locked',
            'WAIT_CLEAN' => 'pending_cleaning',
            'CLEANING' => 'cleaning',
            default => 'idle',
        };
    }

    private function resolveLegacyStoreId(int $storeId): int
    {
        $legacyStoreId = (int) DB::table('stores')
            ->where('id', $storeId)
            ->value('legacy_store_id');

        return $legacyStoreId > 0 ? $legacyStoreId : $storeId;
    }
}
