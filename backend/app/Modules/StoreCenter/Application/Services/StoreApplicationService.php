<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Application\Services;

use App\Modules\AdminConfig\Application\Services\PriceConfigCenter;
use App\Modules\StoreCenter\Domain\Enums\StoreStatus;
use App\Modules\StoreCenter\Domain\Exceptions\StoreAdminException;
use App\Shared\Support\LegacyAdminPreviewRepository;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreApplicationService
{
    public function __construct(
        private readonly StoreQueryService $storeQueryService,
        private readonly StoreBusinessHourService $storeBusinessHourService,
        private readonly ?LegacyAdminPreviewRepository $legacyAdminPreviewRepository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function publicIndex(array $filters = []): array
    {
        return $this->payload('public.index', $filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function publicShow(int $storeId): array
    {
        return $this->detailPayload('public.show', $storeId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function merchantIndex(array $filters = []): array
    {
        $result = $this->adminIndex($filters);

        return [
            'items' => array_map(function (array $item): array {
                return [
                    ...$item,
                    'store_id' => $item['id'],
                    'store_name' => $item['name'],
                    'business_status' => strtoupper((string) ($item['open_status'] ?? 'closed')),
                    'effective_status' => strtoupper((string) ($item['open_status'] ?? 'closed')),
                    'auth_list' => ['21', '24', '31'],
                    'images' => [],
                ];
            }, $result['items']),
            'meta' => $result['meta'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function merchantShow(int $storeId): array
    {
        $detail = $this->adminShow($storeId);

        return [
            ...$detail,
            'store_id' => $detail['id'],
            'store_name' => $detail['name'],
            'business_status' => strtoupper((string) ($detail['open_status'] ?? 'closed')),
            'effective_status' => strtoupper((string) ($detail['open_status'] ?? 'closed')),
            'auth_list' => ['21', '24', '31'],
            'images' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function merchantDashboard(int $storeId): array
    {
        $roomOverview = $this->roomOverview($storeId);
        $orderSummary = $this->merchantTodayOrderSummary($storeId);

        return [
            'store_id' => $storeId,
            'stat' => [
                'total' => (int) $roomOverview['total_rooms'],
                'idle' => (int) $roomOverview['idle_rooms'],
                'in_use' => (int) $roomOverview['in_use_rooms'],
                'cleaning' => (int) $roomOverview['wait_clean_rooms'],
                'pending_cleaning' => (int) $roomOverview['wait_clean_rooms'],
                'maintenance' => (int) $roomOverview['maintenance_rooms'],
                'locked' => 0,
                'today_order_count' => $orderSummary['order_count'],
                'today_revenue_amount' => $orderSummary['revenue_amount'],
                'pending_count' => $orderSummary['pending_count'],
            ],
            'room_overview' => $roomOverview,
            'order_summary' => $orderSummary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function merchantRoomCategories(int $storeId): array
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
                    'business_type' => (string) $row->business_type,
                    'room_count' => $roomCount,
                    'available_room_count' => $roomCount,
                ];
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'current_page' => 1,
                'page_size' => count($items),
                'total' => count($items),
                'total_pages' => 1,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function merchantRooms(int $storeId, array $filters = []): array
    {
        $query = DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->where('rooms.store_id', $storeId)
            ->whereNull('rooms.deleted_at')
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.room_type_id',
                'rooms.legacy_carport_id',
                'rooms.name',
                'rooms.code',
                'rooms.status',
                'rooms.enabled_flag',
                'room_types.name as room_type_name',
                'room_types.business_type',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
                'room_status_projections.current_order_id',
                'room_status_projections.last_changed_at',
            ]);

        $categoryId = $this->nullableInt($filters['category_id'] ?? $filters['room_type_id'] ?? null);
        if ($categoryId !== null && $categoryId > 0) {
            $query->where('rooms.room_type_id', $categoryId);
        }

        $roomState = strtoupper(trim((string) ($filters['room_state'] ?? $filters['status'] ?? '')));
        if ($roomState !== '') {
            $query->whereRaw("COALESCE(room_status_projections.current_state, 'IDLE') = ?", [$roomState]);
        }

        $items = $query
            ->orderBy('rooms.sort')
            ->orderBy('rooms.id')
            ->get()
            ->map(fn ($row): array => $this->transformMerchantRoomRow((array) $row))
            ->values()
            ->all();

        return [
            'items' => $items,
            'stat' => $this->merchantRoomStat($items),
            'meta' => [
                'current_page' => 1,
                'page_size' => count($items),
                'total' => count($items),
                'total_pages' => 1,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function adminIndex(array $filters = []): array
    {
        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->listStores($filters);
        }

        $filters = $this->storeQueryService->normalizeFilters($filters);
        $query = $this->baseListQuery();

        if ($filters['franchisee_id']) {
            $query->where('stores.franchisee_id', (int) $filters['franchisee_id']);
        }

        if ($filters['city']) {
            $query->where('store_profiles.city', (string) $filters['city']);
        }

        if ($filters['status']) {
            $query->where('stores.status', (string) $filters['status']);
        }

        if ($filters['open_status']) {
            $query->where('stores.open_status', (string) $filters['open_status']);
        }

        if ($filters['device_online_status']) {
            $query->where('device_stats.device_online_status', (string) $filters['device_online_status']);
        }

        if ($filters['business_type']) {
            $query->where('stores.primary_business_type', (string) $filters['business_type']);
        }

        if ($filters['keyword']) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(function (Builder $builder) use ($keyword): void {
                $builder
                    ->where('stores.name', 'like', $keyword)
                    ->orWhere('stores.code', 'like', $keyword)
                    ->orWhere('store_profiles.display_name', 'like', $keyword)
                    ->orWhere('stores.contact_name', 'like', $keyword)
                    ->orWhere('stores.contact_mobile', 'like', $keyword);
            });
        }

        $total = (clone $query)->count();
        $page = (int) $filters['page'];
        $pageSize = (int) $filters['page_size'];

        $items = $query
            ->orderByDesc('stores.updated_at')
            ->orderByDesc('stores.id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn ($record): array => $this->transformListItem((array) $record))
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
            'supported_business_types' => $this->storeBusinessHourService->supportedBusinessTypes(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminShow(int $storeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyPreview()->getStoreDetail($storeId);
            if ($detail === []) {
                throw StoreAdminException::notFound($storeId);
            }

            return $detail;
        }

        $detail = $this->findDetailRecord($storeId);

        return [
            'id' => $detail['id'],
            'name' => $detail['name'],
            'status' => $detail['status'],
            'status_text' => $this->statusText((string) $detail['status']),
            'open_status' => $detail['open_status'],
            'open_status_text' => $this->openStatusText((string) $detail['open_status']),
            'device_online_status' => $detail['device_online_status'],
            'device_online_status_text' => $this->deviceOnlineStatusText((string) $detail['device_online_status']),
            'basic_info' => $detail,
            'business_hours' => $this->businessHours($storeId),
            'feature_flags' => $this->featureFlags($storeId),
            'images' => $this->images($storeId),
            'wifi_info' => $this->wifiInfo($storeId),
            'status_logs' => $this->statusLogs($storeId),
            'third_party_binding_summary' => $this->thirdPartyBindingSummary($storeId),
            'supported_business_types' => $this->storeBusinessHourService->supportedBusinessTypes(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminOverview360(int $storeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $overview = $this->legacyPreview()->getStoreOverview360($storeId);
            if ($overview === []) {
                throw StoreAdminException::notFound($storeId);
            }

            return $overview;
        }

        $detail = $this->findDetailRecord($storeId);

        return [
            'store_summary' => [
                'id' => $detail['id'],
                'name' => $detail['name'],
                'display_name' => $detail['display_name'],
                'status' => $detail['status'],
                'status_text' => $this->statusText((string) $detail['status']),
                'open_status' => $detail['open_status'],
                'open_status_text' => $this->openStatusText((string) $detail['open_status']),
                'device_online_status' => $detail['device_online_status'],
                'device_online_status_text' => $this->deviceOnlineStatusText((string) $detail['device_online_status']),
                'franchisee_name' => $detail['franchisee_name'],
                'city' => $detail['city'],
                'district' => $detail['district'],
                'address_line' => $detail['address_line'],
                'primary_business_type' => $detail['primary_business_type'],
                'device_count' => $detail['device_count'],
                'online_device_count' => $detail['online_device_count'],
                'offline_device_count' => $detail['offline_device_count'],
            ],
            'room_overview' => $this->roomOverview($storeId),
            'device_overview' => $this->deviceOverview($storeId),
            'price_overview' => $this->priceOverview($storeId),
            'seven_day_metrics' => $this->sevenDayMetrics($storeId),
            'exception_overview' => $this->exceptionOverview($storeId),
            'jump_links' => [
                'rooms' => '/rooms?store_id=' . $storeId,
                'devices' => '/devices?store_id=' . $storeId,
                'prices' => '/finance?store_id=' . $storeId,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function adminStore(array $payload): array
    {
        $storeId = DB::transaction(function () use ($payload): int {
            $now = now();
            $status = $this->resolveStatus((string) ($payload['status'] ?? StoreStatus::DRAFT->value));
            $openStatus = $this->resolveOpenStatus((string) ($payload['open_status'] ?? 'closed'));
            $primaryBusinessType = (string) ($payload['primary_business_type'] ?? 'general');

            $storeId = (int) DB::table('stores')->insertGetId([
                'legacy_store_id' => $this->nullableInt($payload['legacy_store_id'] ?? null),
                'franchisee_id' => (int) $payload['franchisee_id'],
                'code' => $this->nullableString($payload['code'] ?? null),
                'name' => trim((string) $payload['name']),
                'status' => $status->value,
                'open_status' => $openStatus,
                'primary_business_type' => $primaryBusinessType,
                'store_types' => $this->encodeJson($payload['store_types'] ?? [$primaryBusinessType]),
                'contact_name' => $this->nullableString($payload['contact_name'] ?? null),
                'contact_mobile' => $this->nullableString($payload['contact_mobile'] ?? null),
                'geo_lat' => $this->nullableDecimal($payload['geo_lat'] ?? null),
                'geo_lng' => $this->nullableDecimal($payload['geo_lng'] ?? null),
                'published_at' => $status === StoreStatus::ACTIVE ? $now : null,
                'renewed_at' => $payload['renewed_at'] ?? null,
                'expired_at' => $payload['expired_at'] ?? null,
                'meta' => $this->encodeJson($payload['meta'] ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('store_profiles')->insert([
                'store_id' => $storeId,
                'display_name' => $this->nullableString($payload['display_name'] ?? null) ?? trim((string) $payload['name']),
                'short_name' => $this->nullableString($payload['short_name'] ?? null),
                'service_phone' => $this->nullableString($payload['service_phone'] ?? null),
                'province' => $this->nullableString($payload['province'] ?? null),
                'city' => $this->nullableString($payload['city'] ?? null),
                'district' => $this->nullableString($payload['district'] ?? null),
                'address_line' => $this->nullableString($payload['address_line'] ?? null),
                'description' => $this->nullableString($payload['description'] ?? null),
                'notice' => $this->nullableString($payload['notice'] ?? null),
                'meta' => $this->encodeJson($payload['profile_meta'] ?? null),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            $this->insertStatusLog(
                $storeId,
                StoreStatus::DRAFT,
                $status,
                (string) ($payload['status_reason'] ?? 'store created'),
                $this->nullableInt($payload['operator_id'] ?? null),
                $now->toDateTimeString(),
            );

            return $storeId;
        });

        return $this->adminShow($storeId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function adminUpdate(int $storeId, array $payload): array
    {
        $existing = $this->findStoreRecord($storeId);
        $profile = $this->findProfileRecord($storeId);

        DB::transaction(function () use ($storeId, $payload, $existing, $profile): void {
            $now = now();
            $nextStatus = isset($payload['status'])
                ? $this->resolveStatus((string) $payload['status'])
                : StoreStatus::from((string) $existing['status']);
            $nextOpenStatus = isset($payload['open_status'])
                ? $this->resolveOpenStatus((string) $payload['open_status'])
                : (string) $existing['open_status'];
            $primaryBusinessType = (string) ($payload['primary_business_type'] ?? $existing['primary_business_type']);

            DB::table('stores')
                ->where('id', $storeId)
                ->whereNull('deleted_at')
                ->update([
                    'legacy_store_id' => $this->nullableInt($payload['legacy_store_id'] ?? $existing['legacy_store_id']),
                    'franchisee_id' => (int) ($payload['franchisee_id'] ?? $existing['franchisee_id']),
                    'code' => $this->nullableString($payload['code'] ?? $existing['code']),
                    'name' => trim((string) ($payload['name'] ?? $existing['name'])),
                    'status' => $nextStatus->value,
                    'open_status' => $nextOpenStatus,
                    'primary_business_type' => $primaryBusinessType,
                    'store_types' => $this->encodeJson(
                        $payload['store_types'] ?? $this->decodeJson($existing['store_types']) ?? [$primaryBusinessType]
                    ),
                    'contact_name' => $this->nullableString($payload['contact_name'] ?? $existing['contact_name']),
                    'contact_mobile' => $this->nullableString($payload['contact_mobile'] ?? $existing['contact_mobile']),
                    'geo_lat' => $this->nullableDecimal($payload['geo_lat'] ?? $existing['geo_lat']),
                    'geo_lng' => $this->nullableDecimal($payload['geo_lng'] ?? $existing['geo_lng']),
                    'renewed_at' => $payload['renewed_at'] ?? $existing['renewed_at'],
                    'expired_at' => $payload['expired_at'] ?? $existing['expired_at'],
                    'meta' => $this->encodeJson($payload['meta'] ?? $this->decodeJson($existing['meta'])),
                    'updated_at' => $now,
                ]);

            if ($profile === null) {
                DB::table('store_profiles')->insert([
                    'store_id' => $storeId,
                    'display_name' => $this->nullableString($payload['display_name'] ?? null) ?? trim((string) ($payload['name'] ?? $existing['name'])),
                    'short_name' => $this->nullableString($payload['short_name'] ?? null),
                    'service_phone' => $this->nullableString($payload['service_phone'] ?? null),
                    'province' => $this->nullableString($payload['province'] ?? null),
                    'city' => $this->nullableString($payload['city'] ?? null),
                    'district' => $this->nullableString($payload['district'] ?? null),
                    'address_line' => $this->nullableString($payload['address_line'] ?? null),
                    'description' => $this->nullableString($payload['description'] ?? null),
                    'notice' => $this->nullableString($payload['notice'] ?? null),
                    'meta' => $this->encodeJson($payload['profile_meta'] ?? null),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);
            } else {
                DB::table('store_profiles')
                    ->where('store_id', $storeId)
                    ->whereNull('deleted_at')
                    ->update([
                        'display_name' => $this->nullableString($payload['display_name'] ?? $profile['display_name'])
                            ?? trim((string) ($payload['name'] ?? $existing['name'])),
                        'short_name' => $this->nullableString($payload['short_name'] ?? $profile['short_name']),
                        'service_phone' => $this->nullableString($payload['service_phone'] ?? $profile['service_phone']),
                        'province' => $this->nullableString($payload['province'] ?? $profile['province']),
                        'city' => $this->nullableString($payload['city'] ?? $profile['city']),
                        'district' => $this->nullableString($payload['district'] ?? $profile['district']),
                        'address_line' => $this->nullableString($payload['address_line'] ?? $profile['address_line']),
                        'description' => $this->nullableString($payload['description'] ?? $profile['description']),
                        'notice' => $this->nullableString($payload['notice'] ?? $profile['notice']),
                        'meta' => $this->encodeJson($payload['profile_meta'] ?? $this->decodeJson($profile['meta'])),
                        'updated_at' => $now,
                    ]);
            }

            if ((string) $existing['status'] !== $nextStatus->value) {
                $this->insertStatusLog(
                    $storeId,
                    StoreStatus::from((string) $existing['status']),
                    $nextStatus,
                    (string) ($payload['status_reason'] ?? 'store updated'),
                    $this->nullableInt($payload['operator_id'] ?? null),
                    $now->toDateTimeString(),
                );
            }
        });

        return $this->adminShow($storeId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function adminChangeStatus(int $storeId, array $payload): array
    {
        $existing = $this->findStoreRecord($storeId);
        $currentStatus = StoreStatus::from((string) $existing['status']);
        $targetStatus = $this->resolveStatus((string) $payload['status']);
        $reason = trim((string) ($payload['reason'] ?? ''));
        $reason = $reason !== '' ? $reason : ($targetStatus === StoreStatus::ACTIVE ? 'store enabled' : 'store paused');

        DB::transaction(function () use ($storeId, $existing, $currentStatus, $targetStatus, $reason, $payload): void {
            if ($currentStatus === $targetStatus) {
                return;
            }

            $updatePayload = [
                'status' => $targetStatus->value,
                'updated_at' => now(),
            ];

            if ($targetStatus === StoreStatus::ACTIVE && $existing['published_at'] === null) {
                $updatePayload['published_at'] = now();
            }

            DB::table('stores')
                ->where('id', $storeId)
                ->whereNull('deleted_at')
                ->update($updatePayload);

            $this->insertStatusLog(
                $storeId,
                $currentStatus,
                $targetStatus,
                $reason,
                $this->nullableInt($payload['operator_id'] ?? null),
                now()->toDateTimeString(),
            );
        });

        return [
            'store' => $this->adminShow($storeId),
            'status_logs' => $this->statusLogs($storeId),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function businessHours(int $storeId): array
    {
        $this->findStoreRecord($storeId);

        $rows = DB::table('store_business_hours')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->orderBy('business_type')
            ->orderBy('weekday')
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'store_id' => (int) $record->store_id,
                'business_type' => (string) $record->business_type,
                'weekday' => $record->weekday !== null ? (int) $record->weekday : null,
                'enabled' => (bool) $record->enabled,
                'start_time' => $record->start_time,
                'end_time' => $record->end_time,
                'cross_day' => (bool) $record->cross_day,
            ])
            ->all();

        if ($rows === []) {
            return $this->storeBusinessHourService->defaultTemplate($storeId);
        }

        return $this->storeBusinessHourService->sortHours($rows);
    }

    /**
     * @param list<array<string, mixed>> $businessHours
     * @return list<array<string, mixed>>
     */
    public function updateBusinessHours(int $storeId, array $businessHours): array
    {
        $this->findStoreRecord($storeId);

        DB::transaction(function () use ($storeId, $businessHours): void {
            DB::table('store_business_hours')->where('store_id', $storeId)->delete();

            $now = now();
            $rows = [];

            foreach ($this->storeBusinessHourService->sortHours($businessHours) as $item) {
                if (($item['start_time'] ?? null) === null xor ($item['end_time'] ?? null) === null) {
                    throw StoreAdminException::invalidBusinessHour('Both start_time and end_time must be provided together.');
                }

                $rows[] = [
                    'store_id' => $storeId,
                    'business_type' => (string) $item['business_type'],
                    'weekday' => $item['weekday'] !== null ? (int) $item['weekday'] : null,
                    'enabled' => (bool) ($item['enabled'] ?? true),
                    'start_time' => $this->nullableString($item['start_time'] ?? null),
                    'end_time' => $this->nullableString($item['end_time'] ?? null),
                    'cross_day' => (bool) ($item['cross_day'] ?? false),
                    'meta' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            if ($rows !== []) {
                DB::table('store_business_hours')->insert($rows);
            }
        });

        return $this->businessHours($storeId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function featureFlags(int $storeId): array
    {
        $this->findStoreRecord($storeId);

        $rows = DB::table('store_feature_flags')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->orderBy('business_type')
            ->orderBy('feature_code')
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'store_id' => (int) $record->store_id,
                'business_type' => (string) $record->business_type,
                'feature_code' => (string) $record->feature_code,
                'enabled' => (bool) $record->enabled,
                'source' => (string) $record->source,
                'meta' => $this->decodeJson($record->meta),
            ])
            ->values()
            ->all();

        return $rows !== [] ? $rows : $this->defaultFeatureFlags($storeId);
    }

    /**
     * @param list<array<string, mixed>> $featureFlags
     * @return list<array<string, mixed>>
     */
    public function updateFeatureFlags(int $storeId, array $featureFlags): array
    {
        $this->findStoreRecord($storeId);

        DB::transaction(function () use ($storeId, $featureFlags): void {
            DB::table('store_feature_flags')->where('store_id', $storeId)->delete();

            $now = now();
            $rows = [];

            foreach ($featureFlags as $item) {
                $rows[] = [
                    'store_id' => $storeId,
                    'business_type' => (string) ($item['business_type'] ?? 'general'),
                    'feature_code' => (string) $item['feature_code'],
                    'enabled' => (bool) ($item['enabled'] ?? false),
                    'source' => (string) ($item['source'] ?? 'manual'),
                    'meta' => $this->encodeJson($item['meta'] ?? null),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            if ($rows !== []) {
                DB::table('store_feature_flags')->insert($rows);
            }
        });

        return $this->featureFlags($storeId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function images(int $storeId): array
    {
        $this->findStoreRecord($storeId);

        return DB::table('store_images')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'store_id' => (int) $record->store_id,
                'business_type' => $record->business_type,
                'image_type' => (string) $record->image_type,
                'image_url' => (string) $record->image_url,
                'sort_order' => (int) $record->sort_order,
                'is_cover' => (bool) $record->is_cover,
                'meta' => $this->decodeJson($record->meta),
            ])
            ->values()
            ->all();
    }

    /**
     * @param list<array<string, mixed>> $images
     * @return list<array<string, mixed>>
     */
    public function updateImages(int $storeId, array $images): array
    {
        $this->findStoreRecord($storeId);

        DB::transaction(function () use ($storeId, $images): void {
            DB::table('store_images')->where('store_id', $storeId)->delete();

            $now = now();
            $rows = [];

            foreach ($images as $index => $item) {
                $rows[] = [
                    'store_id' => $storeId,
                    'legacy_store_pic_id' => null,
                    'business_type' => $this->nullableString($item['business_type'] ?? null),
                    'image_type' => (string) $item['image_type'],
                    'image_url' => (string) $item['image_url'],
                    'sort_order' => (int) ($item['sort_order'] ?? $index),
                    'is_cover' => (bool) ($item['is_cover'] ?? false),
                    'meta' => $this->encodeJson($item['meta'] ?? null),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            if ($rows !== []) {
                DB::table('store_images')->insert($rows);
            }
        });

        return $this->images($storeId);
    }

    /**
     * @return array<string, mixed>
     */
    public function wifiInfo(int $storeId): array
    {
        $this->findStoreRecord($storeId);
        $profile = $this->findProfileRecord($storeId);
        $meta = $this->decodeJson($profile['meta'] ?? null);
        $wifi = is_array($meta) && is_array($meta['wifi_info'] ?? null) ? $meta['wifi_info'] : [];

        return [
            'wifi_name' => $this->nullableString($wifi['wifi_name'] ?? null),
            'wifi_password' => $this->nullableString($wifi['wifi_password'] ?? null),
            'wifi_notice' => $this->nullableString($wifi['wifi_notice'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $wifiInfo
     * @return array<string, mixed>
     */
    public function updateWifiInfo(int $storeId, array $wifiInfo): array
    {
        $store = $this->findStoreRecord($storeId);
        $profile = $this->findProfileRecord($storeId);
        $meta = $this->decodeJson($profile['meta'] ?? null);
        $meta = is_array($meta) ? $meta : [];
        $meta['wifi_info'] = [
            'wifi_name' => $this->nullableString($wifiInfo['wifi_name'] ?? null),
            'wifi_password' => $this->nullableString($wifiInfo['wifi_password'] ?? null),
            'wifi_notice' => $this->nullableString($wifiInfo['wifi_notice'] ?? null),
        ];

        if ($profile === null) {
            DB::table('store_profiles')->insert([
                'store_id' => $storeId,
                'display_name' => (string) $store['name'],
                'meta' => $this->encodeJson($meta),
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]);
        } else {
            DB::table('store_profiles')
                ->where('store_id', $storeId)
                ->whereNull('deleted_at')
                ->update([
                    'meta' => $this->encodeJson($meta),
                    'updated_at' => now(),
                ]);
        }

        return $this->wifiInfo($storeId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function thirdPartyBindings(int $storeId): array
    {
        return $this->thirdPartyBindingSummary($storeId)['items'];
    }

    /**
     * @return array<string, mixed>
     */
    public function importLegacyGroupBuyingData(int $storeId): array
    {
        $this->findStoreRecord($storeId);

        $legacyBindings = $this->legacyThirdPartyBindingSummary($storeId);
        $legacyItems = is_array($legacyBindings['items'] ?? null) ? $legacyBindings['items'] : [];

        if ($legacyItems !== []) {
            $this->updateThirdPartyBindings($storeId, array_map(function (array $item): array {
                return [
                    'channel' => (string) ($item['channel'] ?? ''),
                    'business_type' => (string) ($item['business_type'] ?? 'general'),
                    'binding_status' => (string) ($item['binding_status'] ?? 'draft'),
                    'external_store_id' => $item['external_store_id'] ?? null,
                    'external_shop_id' => $item['external_shop_id'] ?? null,
                    'external_org_id' => $item['external_org_id'] ?? null,
                    'payload' => null,
                ];
            }, $legacyItems));
        }

        $settings = $this->groupBuyingSettings($storeId);
        $platform = is_array($settings['platform_group_buying'] ?? null) ? $settings['platform_group_buying'] : [];
        $thirdParty = is_array($settings['third_party_group_buying'] ?? null) ? $settings['third_party_group_buying'] : [];
        $channels = is_array($thirdParty['channels'] ?? null) ? $thirdParty['channels'] : [];

        $payload = [
            'platform_group_buying' => [
                'enabled' => $this->boolValue($platform['enabled'] ?? false),
                'sale_status' => (string) ($platform['sale_status'] ?? 'draft'),
                'display_name' => $this->nullableString($platform['display_name'] ?? null),
                'product_title' => $this->nullableString($platform['product_title'] ?? null),
                'booking_notice' => $this->nullableString($platform['booking_notice'] ?? null),
                'applicable_business_types' => $this->stringList($platform['applicable_business_types'] ?? []),
                'support_reservation' => $this->boolValue($platform['support_reservation'] ?? true),
                'support_walk_in' => $this->boolValue($platform['support_walk_in'] ?? false),
                'support_renewal' => $this->boolValue($platform['support_renewal'] ?? false),
                'support_refund_sync' => $this->boolValue($platform['support_refund_sync'] ?? false),
            ],
            'third_party_group_buying' => [
                'enabled' => $this->boolValue($thirdParty['enabled'] ?? true),
                'auto_sync_inventory' => $this->boolValue($thirdParty['auto_sync_inventory'] ?? false),
                'auto_sync_writeoff' => $this->boolValue($thirdParty['auto_sync_writeoff'] ?? true),
                'channels' => array_map(function (array $channel): array {
                    $channelCode = (string) ($channel['channel'] ?? '');
                    $bindingStatus = (string) ($channel['binding_status'] ?? 'draft');
                    $enabled = $this->boolValue($channel['enabled'] ?? false);

                    if (($channel['external_store_id'] ?? null) !== null && $channel['external_store_id'] !== '') {
                        $bindingStatus = $bindingStatus === 'draft' ? 'active' : $bindingStatus;
                        $enabled = true;
                    }

                    return [
                        'channel' => $channelCode,
                        'channel_label' => $this->channelLabelForStoreCenter($channelCode),
                        'enabled' => $enabled,
                        'binding_status' => $bindingStatus,
                        'external_store_id' => $this->nullableString($channel['external_store_id'] ?? null),
                        'external_product_id' => $this->nullableString($channel['external_product_id'] ?? null),
                        'external_sku_id' => $this->nullableString($channel['external_sku_id'] ?? null),
                        'verify_mode' => (string) ($channel['verify_mode'] ?? 'manual'),
                        'settlement_mode' => (string) ($channel['settlement_mode'] ?? 'channel_direct'),
                        'remarks' => $this->nullableString($channel['remarks'] ?? null),
                    ];
                }, array_filter($channels, static fn ($channel): bool => is_array($channel))),
            ],
        ];

        return [
            'group_buying_settings' => $this->updateGroupBuyingSettings($storeId, $payload),
            'third_party_bindings' => $this->thirdPartyBindingSummary($storeId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function groupBuyingSettings(int $storeId): array
    {
        $this->findStoreRecord($storeId);
        $profile = $this->findProfileRecord($storeId);
        $meta = $this->decodeJson($profile['meta'] ?? null);
        $meta = is_array($meta) ? $meta : [];
        $settings = is_array($meta['group_buying_settings'] ?? null) ? $meta['group_buying_settings'] : [];

        return $this->normalizeGroupBuyingSettings(
            $storeId,
            $settings,
            $this->thirdPartyBindingSummary($storeId),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateGroupBuyingSettings(int $storeId, array $payload): array
    {
        $store = $this->findStoreRecord($storeId);
        $profile = $this->findProfileRecord($storeId);
        $meta = $this->decodeJson($profile['meta'] ?? null);
        $meta = is_array($meta) ? $meta : [];

        $meta['group_buying_settings'] = $this->normalizeGroupBuyingSettings(
            $storeId,
            $payload,
            $this->thirdPartyBindingSummary($storeId),
        );

        if ($profile === null) {
            DB::table('store_profiles')->insert([
                'store_id' => $storeId,
                'display_name' => (string) $store['name'],
                'meta' => $this->encodeJson($meta),
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]);
        } else {
            DB::table('store_profiles')
                ->where('store_id', $storeId)
                ->whereNull('deleted_at')
                ->update([
                    'meta' => $this->encodeJson($meta),
                    'updated_at' => now(),
                ]);
        }

        return $this->groupBuyingSettings($storeId);
    }

    /**
     * @return array<string, mixed>
     */
    public function groupBuyingOperations(int $storeId): array
    {
        $store = $this->findStoreRecord($storeId);
        $settings = $this->groupBuyingSettings($storeId);
        $thirdPartyBindings = $this->thirdPartyBindingSummary($storeId);

        return [
            'store' => [
                'id' => (int) $store['id'],
                'name' => (string) $store['name'],
                'status' => (string) $store['status'],
                'status_text' => $this->statusText((string) $store['status']),
                'open_status' => (string) ($store['open_status'] ?? 'closed'),
                'open_status_text' => $this->openStatusText((string) ($store['open_status'] ?? 'closed')),
            ],
            'group_buying_settings' => $settings,
            'third_party_bindings' => $thirdPartyBindings,
            'benefit_templates' => $this->groupBuyingBenefitTemplates($storeId),
            'benefit_orders' => $this->groupBuyingBenefitOrders($storeId),
            'recharge_orders' => $this->groupBuyingRechargeOrders($storeId),
            'recharge_reward_rules' => $this->groupBuyingRechargeRewardRules($storeId),
            'summary' => $this->groupBuyingSummary($storeId),
        ];
    }

    /**
     * @param list<array<string, mixed>> $bindings
     * @return array<string, mixed>
     */
    public function updateThirdPartyBindings(int $storeId, array $bindings): array
    {
        $this->findStoreRecord($storeId);

        DB::transaction(function () use ($storeId, $bindings): void {
            DB::table('store_third_party_bindings')->where('store_id', $storeId)->delete();

            $now = now();
            $rows = [];

            foreach ($bindings as $item) {
                $status = (string) ($item['binding_status'] ?? 'draft');
                $rows[] = [
                    'store_id' => $storeId,
                    'channel' => (string) $item['channel'],
                    'business_type' => (string) ($item['business_type'] ?? 'general'),
                    'binding_status' => $status,
                    'external_store_id' => $this->nullableString($item['external_store_id'] ?? null),
                    'external_shop_id' => $this->nullableString($item['external_shop_id'] ?? null),
                    'external_org_id' => $this->nullableString($item['external_org_id'] ?? null),
                    'payload' => $this->encodeJson($item['payload'] ?? null),
                    'bound_at' => $status === 'active' ? $now : null,
                    'unbound_at' => $status === 'unbound' ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            if ($rows !== []) {
                DB::table('store_third_party_bindings')->insert($rows);
            }
        });

        return $this->thirdPartyBindingSummary($storeId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function payload(string $scene, array $filters): array
    {
        return [
            'module' => 'StoreCenter',
            'scene' => $scene,
            'status' => 'placeholder',
            'filters' => $this->storeQueryService->normalizeFilters($filters),
            'supports_business_type_hours' => true,
            'supported_business_types' => $this->storeBusinessHourService->supportedBusinessTypes(),
            'message' => 'StoreCenter module skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(string $scene, int $storeId): array
    {
        return [
            'module' => 'StoreCenter',
            'scene' => $scene,
            'status' => 'placeholder',
            'store_id' => $storeId,
            'business_hour_template' => $this->storeBusinessHourService->placeholderTemplate($storeId),
            'message' => 'StoreCenter detail skeleton is ready.',
        ];
    }

    private function baseListQuery(): Builder
    {
        $deviceStats = DB::table('devices')
            ->selectRaw("
                store_id,
                COUNT(*) as device_count,
                SUM(CASE WHEN online_status = 'online' THEN 1 ELSE 0 END) as online_device_count,
                SUM(CASE WHEN online_status = 'offline' THEN 1 ELSE 0 END) as offline_device_count,
                CASE
                    WHEN SUM(CASE WHEN online_status = 'online' THEN 1 ELSE 0 END) > 0 THEN 'online'
                    WHEN SUM(CASE WHEN online_status = 'offline' THEN 1 ELSE 0 END) > 0 THEN 'offline'
                    ELSE 'unknown'
                END as device_online_status
            ")
            ->groupBy('store_id');

        return DB::table('stores')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->leftJoin('store_profiles', function ($join): void {
                $join->on('store_profiles.store_id', '=', 'stores.id')
                    ->whereNull('store_profiles.deleted_at');
            })
            ->leftJoinSub($deviceStats, 'device_stats', function ($join): void {
                $join->on('device_stats.store_id', '=', 'stores.id');
            })
            ->whereNull('stores.deleted_at')
            ->select([
                'stores.id',
                'stores.franchisee_id',
                'stores.legacy_store_id',
                'stores.code',
                'stores.name',
                'stores.status',
                'stores.open_status',
                'stores.primary_business_type',
                'stores.store_types',
                'stores.contact_name',
                'stores.contact_mobile',
                'stores.geo_lat',
                'stores.geo_lng',
                'stores.published_at',
                'stores.renewed_at',
                'stores.expired_at',
                'stores.meta',
                'stores.updated_at',
                'franchisees.name as franchisee_name',
                'store_profiles.display_name',
                'store_profiles.short_name',
                'store_profiles.service_phone',
                'store_profiles.province',
                'store_profiles.city',
                'store_profiles.district',
                'store_profiles.address_line',
                'store_profiles.description',
                'store_profiles.notice',
                'store_profiles.meta as profile_meta',
                DB::raw("COALESCE(device_stats.device_count, 0) as device_count"),
                DB::raw("COALESCE(device_stats.online_device_count, 0) as online_device_count"),
                DB::raw("COALESCE(device_stats.offline_device_count, 0) as offline_device_count"),
                DB::raw("COALESCE(device_stats.device_online_status, 'unknown') as device_online_status"),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findDetailRecord(int $storeId): array
    {
        $record = $this->baseListQuery()
            ->where('stores.id', $storeId)
            ->first();

        if ($record === null) {
            throw StoreAdminException::notFound($storeId);
        }

        return $this->transformDetailItem((array) $record);
    }

    /**
     * @return array<string, mixed>
     */
    private function findStoreRecord(int $storeId): array
    {
        $record = DB::table('stores')
            ->where('id', $storeId)
            ->whereNull('deleted_at')
            ->first();

        if ($record === null) {
            throw StoreAdminException::notFound($storeId);
        }

        return (array) $record;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findProfileRecord(int $storeId): ?array
    {
        $record = DB::table('store_profiles')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->first();

        return $record !== null ? (array) $record : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function statusLogs(int $storeId): array
    {
        return DB::table('store_status_logs')
            ->where('store_id', $storeId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'store_id' => (int) $record->store_id,
                'from_status' => (string) $record->from_status,
                'from_status_text' => $this->statusText((string) $record->from_status),
                'to_status' => (string) $record->to_status,
                'to_status_text' => $this->statusText((string) $record->to_status),
                'reason' => (string) $record->reason,
                'operator_id' => $record->operator_id !== null ? (int) $record->operator_id : null,
                'operator_type' => (string) $record->operator_type,
                'occurred_at' => $record->occurred_at,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function thirdPartyBindingSummary(int $storeId): array
    {
        $items = DB::table('store_third_party_bindings')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->orderBy('channel')
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'channel' => (string) $record->channel,
                'business_type' => (string) $record->business_type,
                'binding_status' => (string) $record->binding_status,
                'external_store_id' => $record->external_store_id,
                'external_shop_id' => $record->external_shop_id,
                'external_org_id' => $record->external_org_id,
                'bound_at' => $record->bound_at,
                'unbound_at' => $record->unbound_at,
            ])
            ->all();

        if ($items === []) {
            return $this->legacyThirdPartyBindingSummary($storeId);
        }

        return [
            'total_bindings' => count($items),
            'active_binding_count' => count(array_filter(
                $items,
                static fn (array $item): bool => $item['binding_status'] === 'active'
            )),
            'channels' => array_values(array_unique(array_map(
                static fn (array $item): string => (string) $item['channel'],
                $items
            ))),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyThirdPartyBindingSummary(int $storeId): array
    {
        if (! $this->legacyPreview()->hasLegacyStoreData()) {
            return [
                'total_bindings' => 0,
                'active_binding_count' => 0,
                'channels' => [],
                'items' => [],
            ];
        }

        $detail = $this->legacyPreview()->getStoreDetail($storeId);
        $summary = is_array($detail['third_party_binding_summary'] ?? null) ? $detail['third_party_binding_summary'] : null;

        if ($summary === null) {
            return [
                'total_bindings' => 0,
                'active_binding_count' => 0,
                'channels' => [],
                'items' => [],
            ];
        }

        $items = array_map(function (array $item): array {
            return [
                'id' => (int) ($item['id'] ?? 0),
                'channel' => (string) ($item['channel'] ?? ''),
                'business_type' => (string) ($item['business_type'] ?? 'general'),
                'binding_status' => (string) ($item['binding_status'] ?? 'draft'),
                'external_store_id' => $this->nullableString($item['external_store_id'] ?? null),
                'external_shop_id' => $this->nullableString($item['external_shop_id'] ?? null),
                'external_org_id' => $this->nullableString($item['external_org_id'] ?? null),
                'bound_at' => $item['bound_at'] ?? null,
                'unbound_at' => $item['unbound_at'] ?? null,
            ];
        }, array_filter((array) ($summary['items'] ?? []), static fn ($item): bool => is_array($item)));

        return [
            'total_bindings' => (int) ($summary['total_bindings'] ?? count($items)),
            'active_binding_count' => (int) ($summary['active_binding_count'] ?? count(array_filter(
                $items,
                static fn (array $item): bool => ($item['binding_status'] ?? '') === 'active'
            ))),
            'channels' => array_values(array_map(
                static fn ($item): string => (string) $item,
                array_filter((array) ($summary['channels'] ?? []), static fn ($item): bool => is_scalar($item) && (string) $item !== '')
            )),
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array<string, mixed> $bindingSummary
     * @return array<string, mixed>
     */
    private function normalizeGroupBuyingSettings(int $storeId, array $raw, array $bindingSummary): array
    {
        $platformRaw = is_array($raw['platform_group_buying'] ?? null) ? $raw['platform_group_buying'] : [];
        $thirdPartyRaw = is_array($raw['third_party_group_buying'] ?? null) ? $raw['third_party_group_buying'] : [];
        $channelRawItems = is_array($thirdPartyRaw['channels'] ?? null) ? $thirdPartyRaw['channels'] : [];
        $bindingItems = is_array($bindingSummary['items'] ?? null) ? $bindingSummary['items'] : [];

        $bindingIndex = [];
        foreach ($bindingItems as $bindingItem) {
            if (! is_array($bindingItem)) {
                continue;
            }

            $channelCode = strtolower((string) ($bindingItem['channel'] ?? ''));
            if ($channelCode !== '') {
                $bindingIndex[$channelCode] = $bindingItem;
            }
        }

        $channelInputIndex = [];
        foreach ($channelRawItems as $channelItem) {
            if (! is_array($channelItem)) {
                continue;
            }

            $channelCode = strtolower(trim((string) ($channelItem['channel'] ?? '')));
            if ($channelCode !== '') {
                $channelInputIndex[$channelCode] = $channelItem;
            }
        }

        $channelCodes = array_values(array_unique(array_filter(array_merge(
            ['douyin_coupon', 'meituan_coupon'],
            array_keys($bindingIndex),
            array_keys($channelInputIndex),
        ))));

        $channels = [];
        foreach ($channelCodes as $channelCode) {
            $channelInput = $channelInputIndex[$channelCode] ?? [];
            $binding = $bindingIndex[$channelCode]
                ?? $bindingIndex[str_replace('_coupon', '', $channelCode)] ?? [];

            $normalizedChannel = $channelCode === 'douyin'
                ? 'douyin_coupon'
                : ($channelCode === 'meituan' ? 'meituan_coupon' : $channelCode);

            $channels[] = [
                'channel' => $normalizedChannel,
                'channel_label' => $this->channelLabelForStoreCenter($normalizedChannel),
                'enabled' => $this->boolValue($channelInput['enabled'] ?? (($binding['binding_status'] ?? 'draft') === 'active')),
                'binding_status' => (string) ($channelInput['binding_status'] ?? $binding['binding_status'] ?? 'draft'),
                'external_store_id' => $this->nullableString($channelInput['external_store_id'] ?? $binding['external_store_id'] ?? null),
                'external_product_id' => $this->nullableString($channelInput['external_product_id'] ?? null),
                'external_sku_id' => $this->nullableString($channelInput['external_sku_id'] ?? null),
                'verify_mode' => (string) ($channelInput['verify_mode'] ?? 'manual'),
                'settlement_mode' => (string) ($channelInput['settlement_mode'] ?? 'channel_direct'),
                'remarks' => $this->nullableString($channelInput['remarks'] ?? null),
            ];
        }

        return [
            'store_id' => $storeId,
            'platform_group_buying' => [
                'enabled' => $this->boolValue($platformRaw['enabled'] ?? false),
                'sale_status' => (string) ($platformRaw['sale_status'] ?? 'draft'),
                'display_name' => $this->nullableString($platformRaw['display_name'] ?? null),
                'product_title' => $this->nullableString($platformRaw['product_title'] ?? null),
                'booking_notice' => $this->nullableString($platformRaw['booking_notice'] ?? null),
                'applicable_business_types' => $this->stringList($platformRaw['applicable_business_types'] ?? []),
                'support_reservation' => $this->boolValue($platformRaw['support_reservation'] ?? true),
                'support_walk_in' => $this->boolValue($platformRaw['support_walk_in'] ?? false),
                'support_renewal' => $this->boolValue($platformRaw['support_renewal'] ?? false),
                'support_refund_sync' => $this->boolValue($platformRaw['support_refund_sync'] ?? false),
            ],
            'third_party_group_buying' => [
                'enabled' => $this->boolValue($thirdPartyRaw['enabled'] ?? true),
                'auto_sync_inventory' => $this->boolValue($thirdPartyRaw['auto_sync_inventory'] ?? false),
                'auto_sync_writeoff' => $this->boolValue($thirdPartyRaw['auto_sync_writeoff'] ?? true),
                'channels' => $channels,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function groupBuyingBenefitTemplates(int $storeId): array
    {
        if (! Schema::hasTable('benefit_templates')) {
            return [];
        }

        return DB::table('benefit_templates')
            ->leftJoin('stores as legacy_store', 'legacy_store.id', '=', 'benefit_templates.legacy_card_id')
            ->select([
                'benefit_templates.id',
                'benefit_templates.template_no',
                'benefit_templates.benefit_type',
                'benefit_templates.name',
                'benefit_templates.status',
                'benefit_templates.stock_total',
                'benefit_templates.stock_used',
                'benefit_templates.claim_limit_per_user',
                'benefit_templates.valid_from',
                'benefit_templates.valid_until',
                'benefit_templates.legacy_card_id',
                'benefit_templates.rule_snapshot',
                'benefit_templates.updated_at',
                'legacy_store.name as legacy_store_name',
            ])
            ->where(function (Builder $builder) use ($storeId): void {
                $builder->where('benefit_templates.legacy_card_id', $storeId)
                    ->orWhereRaw('JSON_CONTAINS(benefit_templates.rule_snapshot, ?, "$.applicable_store_ids")', [json_encode($storeId)])
                    ->orWhereRaw('JSON_CONTAINS(JSON_EXTRACT(benefit_templates.rule_snapshot, "$.third_party_mapping.mapped_store_ids"), ?)', [json_encode($storeId)]);
            })
            ->orderByDesc('benefit_templates.updated_at')
            ->orderByDesc('benefit_templates.id')
            ->limit(100)
            ->get()
            ->map(function ($record): array {
                $ruleSnapshot = $this->decodeJson($record->rule_snapshot);
                $ruleSnapshot = is_array($ruleSnapshot) ? $ruleSnapshot : [];
                $thirdPartyMapping = is_array($ruleSnapshot['third_party_mapping'] ?? null) ? $ruleSnapshot['third_party_mapping'] : [];

                return [
                    'id' => (int) $record->id,
                    'template_no' => (string) $record->template_no,
                    'benefit_type' => (string) $record->benefit_type,
                    'benefit_type_text' => $this->benefitTypeText((string) $record->benefit_type),
                    'name' => (string) $record->name,
                    'status' => (string) $record->status,
                    'status_text' => $this->benefitStatusText((string) $record->status),
                    'stock_total' => (int) $record->stock_total,
                    'stock_used' => (int) $record->stock_used,
                    'claim_limit_per_user' => (int) $record->claim_limit_per_user,
                    'valid_from' => $record->valid_from !== null ? (string) $record->valid_from : null,
                    'valid_until' => $record->valid_until !== null ? (string) $record->valid_until : null,
                    'legacy_card_id' => $record->legacy_card_id !== null ? (int) $record->legacy_card_id : null,
                    'legacy_store_name' => $record->legacy_store_name !== null ? (string) $record->legacy_store_name : null,
                    'channel_type' => $this->nullableString($thirdPartyMapping['channel_type'] ?? null),
                    'channel_label' => $this->channelLabelForStoreCenter((string) ($thirdPartyMapping['channel_type'] ?? '')),
                    'external_product_id' => $this->nullableString($thirdPartyMapping['external_product_id'] ?? null),
                    'external_sku_id' => $this->nullableString($thirdPartyMapping['external_sku_id'] ?? null),
                    'mapped_store_ids' => $this->intList($thirdPartyMapping['mapped_store_ids'] ?? []),
                    'updated_at' => $record->updated_at !== null ? (string) $record->updated_at : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function groupBuyingBenefitOrders(int $storeId): array
    {
        if (! Schema::hasTable('benefit_orders')) {
            return [];
        }

        return DB::table('benefit_orders')
            ->leftJoin('benefit_templates', 'benefit_templates.id', '=', 'benefit_orders.template_id')
            ->where('benefit_orders.store_id', $storeId)
            ->select([
                'benefit_orders.id',
                'benefit_orders.benefit_order_no',
                'benefit_orders.user_id',
                'benefit_orders.template_id',
                'benefit_orders.benefit_type',
                'benefit_orders.status',
                'benefit_orders.source_type',
                'benefit_orders.source_channel',
                'benefit_orders.grant_status',
                'benefit_orders.payment_order_no',
                'benefit_orders.payment_transaction_no',
                'benefit_orders.third_channel_type',
                'benefit_orders.third_voucher_code',
                'benefit_orders.third_verify_id',
                'benefit_orders.paid_at',
                'benefit_orders.created_at',
                'benefit_templates.name as template_name',
            ])
            ->orderByDesc('benefit_orders.created_at')
            ->limit(100)
            ->get()
            ->map(function ($record): array {
                return [
                    'id' => (int) $record->id,
                    'benefit_order_no' => (string) $record->benefit_order_no,
                    'user_id' => (int) $record->user_id,
                    'template_id' => $record->template_id !== null ? (int) $record->template_id : null,
                    'template_name' => $record->template_name !== null ? (string) $record->template_name : null,
                    'benefit_type' => (string) $record->benefit_type,
                    'benefit_type_text' => $this->benefitTypeText((string) $record->benefit_type),
                    'status' => (string) $record->status,
                    'status_text' => $this->benefitOrderStatusText((string) $record->status),
                    'source_type' => $this->nullableString($record->source_type),
                    'source_type_text' => $this->benefitOrderSourceText((string) ($record->source_type ?? '')),
                    'source_channel' => $this->nullableString($record->source_channel),
                    'source_channel_text' => $this->paymentChannelText((string) ($record->source_channel ?? '')),
                    'grant_status' => (string) $record->grant_status,
                    'grant_status_text' => $this->grantStatusText((string) $record->grant_status),
                    'payment_order_no' => $this->nullableString($record->payment_order_no),
                    'payment_transaction_no' => $this->nullableString($record->payment_transaction_no),
                    'third_channel_type' => $this->nullableString($record->third_channel_type),
                    'third_channel_text' => $this->channelLabelForStoreCenter((string) ($record->third_channel_type ?? '')),
                    'third_voucher_code' => $this->nullableString($record->third_voucher_code),
                    'third_verify_id' => $this->nullableString($record->third_verify_id),
                    'paid_at' => $record->paid_at !== null ? (string) $record->paid_at : null,
                    'created_at' => $record->created_at !== null ? (string) $record->created_at : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function groupBuyingRechargeOrders(int $storeId): array
    {
        if (! Schema::hasTable('recharge_orders')) {
            return [];
        }

        return DB::table('recharge_orders')
            ->where('store_id', $storeId)
            ->select([
                'id',
                'recharge_order_no',
                'user_id',
                'recharge_plan_id',
                'pay_amount',
                'gift_amount',
                'credited_total_amount',
                'payable_amount',
                'status',
                'payment_order_no',
                'payment_transaction_no',
                'paid_at',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(function ($record): array {
                return [
                    'id' => (int) $record->id,
                    'recharge_order_no' => (string) $record->recharge_order_no,
                    'user_id' => (int) $record->user_id,
                    'recharge_plan_id' => $record->recharge_plan_id !== null ? (int) $record->recharge_plan_id : null,
                    'pay_amount' => $this->decimalString($record->pay_amount),
                    'gift_amount' => $this->decimalString($record->gift_amount),
                    'credited_total_amount' => $this->decimalString($record->credited_total_amount),
                    'payable_amount' => $this->decimalString($record->payable_amount),
                    'status' => (string) $record->status,
                    'status_text' => $this->rechargeOrderStatusText((string) $record->status),
                    'payment_order_no' => $this->nullableString($record->payment_order_no),
                    'payment_transaction_no' => $this->nullableString($record->payment_transaction_no),
                    'paid_at' => $record->paid_at !== null ? (string) $record->paid_at : null,
                    'created_at' => $record->created_at !== null ? (string) $record->created_at : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function groupBuyingRechargeRewardRules(int $storeId): array
    {
        if (! Schema::hasTable('recharge_reward_rules')) {
            return [];
        }

        return DB::table('recharge_reward_rules')
            ->where(function (Builder $builder) use ($storeId): void {
                $builder->where('store_id', $storeId)->orWhereNull('store_id');
            })
            ->select([
                'id',
                'rule_no',
                'rule_name',
                'store_id',
                'threshold_amount',
                'reward_type',
                'reward_amount',
                'reward_payload',
                'enabled',
                'updated_at',
            ])
            ->orderByDesc('store_id')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(function ($record): array {
                return [
                    'id' => (int) $record->id,
                    'rule_no' => (string) $record->rule_no,
                    'rule_name' => (string) $record->rule_name,
                    'store_id' => $record->store_id !== null ? (int) $record->store_id : null,
                    'scope_text' => $record->store_id !== null ? '门店专属' : '平台通用',
                    'threshold_amount' => $this->decimalString($record->threshold_amount),
                    'reward_type' => (string) $record->reward_type,
                    'reward_type_text' => $this->rechargeRewardTypeText((string) $record->reward_type),
                    'reward_amount' => $this->decimalString($record->reward_amount),
                    'enabled' => (bool) $record->enabled,
                    'enabled_text' => (bool) $record->enabled ? '启用' : '停用',
                    'reward_payload' => $this->decodeJson($record->reward_payload),
                    'updated_at' => $record->updated_at !== null ? (string) $record->updated_at : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, int|string>
     */
    private function groupBuyingSummary(int $storeId): array
    {
        $benefitTemplates = $this->groupBuyingBenefitTemplates($storeId);
        $benefitOrders = $this->groupBuyingBenefitOrders($storeId);
        $rechargeOrders = $this->groupBuyingRechargeOrders($storeId);

        $thirdPartyTemplateCount = count(array_filter(
            $benefitTemplates,
            static fn (array $item): bool => ($item['benefit_type'] ?? '') === 'third_party_coupon'
        ));
        $memberCardTemplateCount = count(array_filter(
            $benefitTemplates,
            static fn (array $item): bool => in_array(($item['benefit_type'] ?? ''), ['member_card', 'time_card'], true)
        ));

        $rechargeAmount = array_reduce($rechargeOrders, static function (float $carry, array $item): float {
            return $carry + (float) ($item['pay_amount'] ?? 0);
        }, 0.0);

        return [
            'benefit_template_total' => count($benefitTemplates),
            'third_party_coupon_total' => $thirdPartyTemplateCount,
            'member_card_total' => $memberCardTemplateCount,
            'benefit_order_total' => count($benefitOrders),
            'recharge_order_total' => count($rechargeOrders),
            'recharge_total_amount' => number_format($rechargeAmount, 2, '.', ''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function defaultFeatureFlags(int $storeId): array
    {
        $businessTypes = $this->storeBusinessHourService->supportedBusinessTypes();
        $features = [
            'display.enabled' => true,
            'booking.enabled' => true,
            'coupon.enabled' => true,
            'recharge.enabled' => false,
        ];

        $items = [];
        foreach ($businessTypes as $businessType) {
            foreach ($features as $featureCode => $enabled) {
                $items[] = [
                    'id' => null,
                    'store_id' => $storeId,
                    'business_type' => $businessType,
                    'feature_code' => $featureCode,
                    'enabled' => $enabled,
                    'source' => 'default',
                    'meta' => null,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function roomOverview(int $storeId): array
    {
        if (! Schema::hasTable('rooms')) {
            return [
                'total_rooms' => 0,
                'enabled_rooms' => 0,
                'in_use_rooms' => 0,
                'idle_rooms' => 0,
                'wait_clean_rooms' => 0,
                'maintenance_rooms' => 0,
                'items' => [],
            ];
        }

        $rows = DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->leftJoin('room_status_projections', function ($join): void {
                $join->on('room_status_projections.room_id', '=', 'rooms.id');
            })
            ->where('rooms.store_id', $storeId)
            ->whereNull('rooms.deleted_at')
            ->select([
                'rooms.id',
                'rooms.name',
                'rooms.code',
                'rooms.status',
                'rooms.enabled_flag',
                'room_types.name as room_type_name',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
                'room_status_projections.current_order_id',
                'room_status_projections.last_changed_at',
            ])
            ->orderBy('rooms.sort')
            ->orderBy('rooms.id')
            ->get();

        return [
            'total_rooms' => $rows->count(),
            'enabled_rooms' => $rows->filter(static fn ($row): bool => (bool) $row->enabled_flag)->count(),
            'in_use_rooms' => $rows->where('current_state', 'IN_USE')->count(),
            'idle_rooms' => $rows->where('current_state', 'IDLE')->count(),
            'wait_clean_rooms' => $rows->where('current_state', 'WAIT_CLEAN')->count(),
            'maintenance_rooms' => $rows->where('current_state', 'MAINTENANCE')->count(),
            'items' => $rows->take(5)->map(fn ($row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'code' => (string) $row->code,
                'room_type_name' => $row->room_type_name,
                'status' => (string) $row->status,
                'enabled_flag' => (bool) $row->enabled_flag,
                'current_state' => (string) $row->current_state,
                'current_state_text' => $this->roomStateText((string) $row->current_state),
                'current_order_id' => $row->current_order_id !== null ? (int) $row->current_order_id : null,
                'last_changed_at' => $row->last_changed_at,
            ])->values()->all(),
        ];
    }

    /**
     * @return array{order_count:int,revenue_amount:string,pending_count:int}
     */
    private function merchantTodayOrderSummary(int $storeId): array
    {
        if (! Schema::hasTable('orders')) {
            return [
                'order_count' => 0,
                'revenue_amount' => '0.00',
                'pending_count' => 0,
            ];
        }

        $query = DB::table('orders')
            ->where('store_id', $storeId)
            ->whereDate('created_at', now()->toDateString());

        $pendingStatuses = [
            'created',
            'pending',
            'pending_payment',
            'wait_use',
            'in_use',
            'refunding',
        ];

        return [
            'order_count' => (int) (clone $query)->count(),
            'revenue_amount' => number_format((float) ((clone $query)->sum('final_amount') ?? 0), 2, '.', ''),
            'pending_count' => (int) (clone $query)->whereIn('status', $pendingStatuses)->count(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function transformMerchantRoomRow(array $row): array
    {
        $state = strtoupper((string) ($row['current_state'] ?? 'IDLE'));
        $roomId = (int) $row['id'];
        $roomName = (string) $row['name'];
        $categoryName = (string) ($row['room_type_name'] ?: 'Default Room Type');
        $currentOrderId = $row['current_order_id'] !== null ? (int) $row['current_order_id'] : null;
        $availableActions = $this->merchantRoomAvailableActions($state, $currentOrderId);

        return [
            'id' => $roomId,
            'room_id' => $roomId,
            'carport_id' => $row['legacy_carport_id'] !== null ? (int) $row['legacy_carport_id'] : $roomId,
            'store_id' => (int) $row['store_id'],
            'room_name' => $roomName,
            'carport_name' => $roomName,
            'code' => (string) ($row['code'] ?? ''),
            'room_state' => strtolower($state),
            'status' => $state,
            'status_text' => $this->roomStateText($state),
            'room_state_text' => $this->roomStateText($state),
            'category_id' => (int) $row['room_type_id'],
            'category_name' => $categoryName,
            'cate_name' => $categoryName,
            'business_type' => (string) ($row['business_type'] ?: 'general'),
            'enabled_flag' => (bool) $row['enabled_flag'],
            'last_order_end_at' => $row['last_changed_at'] ?? null,
            'current_order' => $currentOrderId === null ? null : [
                'id' => $currentOrderId,
                'order_id' => $currentOrderId,
            ],
            'next_reservation' => null,
            'available_actions' => $availableActions,
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return array<string, int>
     */
    private function merchantRoomStat(array $items): array
    {
        $stat = [
            'total' => count($items),
            'idle' => 0,
            'in_use' => 0,
            'cleaning' => 0,
            'pending_cleaning' => 0,
            'maintenance' => 0,
            'locked' => 0,
        ];

        foreach ($items as $item) {
            $state = strtoupper((string) ($item['status'] ?? ''));

            match ($state) {
                'IDLE' => $stat['idle']++,
                'IN_USE' => $stat['in_use']++,
                'WAIT_CLEAN' => $stat['pending_cleaning']++,
                'CLEANING' => $stat['cleaning']++,
                'MAINTENANCE' => $stat['maintenance']++,
                'LOCKED' => $stat['locked']++,
                default => null,
            };
        }

        return $stat;
    }

    /**
     * @return list<string>
     */
    private function merchantRoomAvailableActions(string $state, ?int $currentOrderId): array
    {
        $actions = ['detail'];

        if ($currentOrderId !== null || $state === 'IN_USE') {
            $actions = array_merge($actions, ['renew', 'change-room', 'finish']);
        }

        if ($state === 'IDLE') {
            $actions[] = 'lock-room';
            $actions[] = 'mark-maintenance';
        }

        if ($state === 'LOCKED') {
            $actions[] = 'unlock-room';
        }

        if ($state === 'WAIT_CLEAN') {
            $actions[] = 'queue-cleaning';
        }

        if (in_array($state, ['MAINTENANCE', 'LOCKED', 'WAIT_CLEAN'], true)) {
            $actions[] = 'resume-room';
        }

        return array_values(array_unique($actions));
    }

    /**
     * @return array<string, mixed>
     */
    private function deviceOverview(int $storeId): array
    {
        if (! Schema::hasTable('devices')) {
            return [
                'total_devices' => 0,
                'online_devices' => 0,
                'offline_devices' => 0,
                'warning_devices' => 0,
                'items' => [],
            ];
        }

        $rows = DB::table('devices')
            ->leftJoin('device_binds', function ($join): void {
                $join->on('device_binds.device_id', '=', 'devices.id')
                    ->where('device_binds.active_flag', '=', 1);
            })
            ->where('devices.store_id', $storeId)
            ->select([
                'devices.id',
                'devices.device_no',
                'devices.name',
                'devices.status',
                'devices.online_status',
                'devices.device_type',
                'devices.device_type_code',
                'device_binds.room_id as current_room_id',
            ])
            ->orderBy('devices.id')
            ->get();

        $warningDevices = 0;
        if (Schema::hasTable('device_alerts')) {
            $warningDevices = DB::table('device_alerts')
                ->join('devices', 'devices.id', '=', 'device_alerts.device_id')
                ->where('devices.store_id', $storeId)
                ->count();
        }

        return [
            'total_devices' => $rows->count(),
            'online_devices' => $rows->where('online_status', 'online')->count(),
            'offline_devices' => $rows->where('online_status', 'offline')->count(),
            'warning_devices' => (int) $warningDevices,
            'items' => $rows->take(5)->map(fn ($row): array => [
                'id' => (int) $row->id,
                'device_no' => (string) $row->device_no,
                'name' => (string) $row->name,
                'status' => (string) $row->status,
                'online_status' => (string) $row->online_status,
                'online_status_text' => $this->deviceOnlineStatusText((string) $row->online_status),
                'device_type' => (string) $row->device_type,
                'device_type_code' => (string) $row->device_type_code,
                'current_room_id' => $row->current_room_id !== null ? (int) $row->current_room_id : null,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function priceOverview(int $storeId): array
    {
        try {
            /** @var PriceConfigCenter $center */
            $center = app(PriceConfigCenter::class);
            $resolved = $center->resolve(['store_id' => $storeId]);
            $matched = is_array($resolved['matched_version'] ?? null) ? $resolved['matched_version'] : null;

            return [
                'scope' => $matched['scope']['scope_type'] ?? 'store',
                'version' => $matched['version_no'] ?? null,
                'effective_at' => $matched['effective_window']['effective_from'] ?? null,
                'status' => $matched['current_status'] ?? ($matched === null ? 'unmatched' : 'unknown'),
                'summary' => $this->priceSummaryText($matched),
                'matched_version' => $matched,
            ];
        } catch (\Throwable) {
            return [
                'scope' => 'store',
                'version' => null,
                'effective_at' => null,
                'status' => 'unavailable',
                'summary' => '价格配置中心暂不可用。',
                'matched_version' => null,
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sevenDayMetrics(int $storeId): array
    {
        if (! Schema::hasTable('orders')) {
            return [
                'days' => 7,
                'order_count' => 0,
                'revenue_amount' => '0.00',
                'room_utilization' => null,
                'room_utilization_label' => '待接入',
                'is_placeholder' => true,
            ];
        }

        $since = now()->subDays(7);
        $query = DB::table('orders')
            ->where('store_id', $storeId)
            ->where('created_at', '>=', $since);

        return [
            'days' => 7,
            'order_count' => (int) (clone $query)->count(),
            'revenue_amount' => number_format((float) ((clone $query)->sum('final_amount') ?? 0), 2, '.', ''),
            'room_utilization' => null,
            'room_utilization_label' => '待接入',
            'is_placeholder' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function exceptionOverview(int $storeId): array
    {
        $offlineDevices = (int) DB::table('devices')
            ->where('store_id', $storeId)
            ->where('online_status', 'offline')
            ->count();

        return [
            'offline_devices' => [
                'count' => $offlineDevices,
                'is_placeholder' => false,
            ],
            'exception_orders' => [
                'count' => 0,
                'is_placeholder' => true,
            ],
            'wait_clean_timeout' => [
                'count' => 0,
                'is_placeholder' => true,
            ],
            'items' => [
                [
                    'code' => 'offline_devices',
                    'label' => '设备离线',
                    'count' => $offlineDevices,
                    'is_placeholder' => false,
                ],
                [
                    'code' => 'exception_orders',
                    'label' => '异常订单',
                    'count' => 0,
                    'is_placeholder' => true,
                ],
                [
                    'code' => 'wait_clean_timeout',
                    'label' => '待清洁超时',
                    'count' => 0,
                    'is_placeholder' => true,
                ],
            ],
        ];
    }

    private function insertStatusLog(
        int $storeId,
        StoreStatus $fromStatus,
        StoreStatus $toStatus,
        string $reason,
        ?int $operatorId,
        string $occurredAt,
    ): void {
        DB::table('store_status_logs')->insert([
            'store_id' => $storeId,
            'from_status' => $fromStatus->value,
            'to_status' => $toStatus->value,
            'reason' => $reason,
            'operator_id' => $operatorId,
            'operator_type' => 'admin',
            'legacy_status_code' => null,
            'occurred_at' => $occurredAt,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    private function transformListItem(array $record): array
    {
        return [
            'id' => (int) $record['id'],
            'franchisee_id' => (int) $record['franchisee_id'],
            'franchisee_name' => $record['franchisee_name'],
            'legacy_store_id' => $record['legacy_store_id'] !== null ? (int) $record['legacy_store_id'] : null,
            'code' => $record['code'],
            'name' => (string) $record['name'],
            'display_name' => $record['display_name'],
            'city' => $record['city'],
            'district' => $record['district'],
            'address_line' => $record['address_line'],
            'status' => (string) $record['status'],
            'status_text' => $this->statusText((string) $record['status']),
            'open_status' => (string) $record['open_status'],
            'open_status_text' => $this->openStatusText((string) $record['open_status']),
            'primary_business_type' => (string) $record['primary_business_type'],
            'store_types' => $this->normalizeStoreTypes($record['store_types']),
            'contact_name' => $record['contact_name'],
            'contact_mobile' => $record['contact_mobile'],
            'service_phone' => $record['service_phone'],
            'device_count' => (int) $record['device_count'],
            'online_device_count' => (int) $record['online_device_count'],
            'offline_device_count' => (int) $record['offline_device_count'],
            'device_online_status' => (string) $record['device_online_status'],
            'device_online_status_text' => $this->deviceOnlineStatusText((string) $record['device_online_status']),
            'updated_at' => $record['updated_at'],
        ];
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    private function transformDetailItem(array $record): array
    {
        return [
            'id' => (int) $record['id'],
            'franchisee_id' => (int) $record['franchisee_id'],
            'franchisee_name' => $record['franchisee_name'],
            'legacy_store_id' => $record['legacy_store_id'] !== null ? (int) $record['legacy_store_id'] : null,
            'code' => $record['code'],
            'name' => (string) $record['name'],
            'display_name' => $record['display_name'],
            'short_name' => $record['short_name'],
            'status' => (string) $record['status'],
            'status_text' => $this->statusText((string) $record['status']),
            'open_status' => (string) $record['open_status'],
            'open_status_text' => $this->openStatusText((string) $record['open_status']),
            'primary_business_type' => (string) $record['primary_business_type'],
            'store_types' => $this->normalizeStoreTypes($record['store_types']),
            'contact_name' => $record['contact_name'],
            'contact_mobile' => $record['contact_mobile'],
            'service_phone' => $record['service_phone'],
            'province' => $record['province'],
            'city' => $record['city'],
            'district' => $record['district'],
            'address_line' => $record['address_line'],
            'description' => $record['description'],
            'notice' => $record['notice'],
            'geo_lat' => $record['geo_lat'],
            'geo_lng' => $record['geo_lng'],
            'published_at' => $record['published_at'],
            'renewed_at' => $record['renewed_at'],
            'expired_at' => $record['expired_at'],
            'meta' => $this->decodeJson($record['meta']),
            'profile_meta' => $this->decodeJson($record['profile_meta']),
            'device_count' => (int) $record['device_count'],
            'online_device_count' => (int) $record['online_device_count'],
            'offline_device_count' => (int) $record['offline_device_count'],
            'device_online_status' => (string) $record['device_online_status'],
            'device_online_status_text' => $this->deviceOnlineStatusText((string) $record['device_online_status']),
            'updated_at' => $record['updated_at'],
        ];
    }

    private function resolveStatus(string $status): StoreStatus
    {
        return StoreStatus::tryFrom($status) ?? throw StoreAdminException::invalidStatus($status);
    }

    private function resolveOpenStatus(string $openStatus): string
    {
        $allowed = ['open', 'closed', 'suspended'];
        if (! in_array($openStatus, $allowed, true)) {
            throw StoreAdminException::invalidOpenStatus($openStatus);
        }

        return $openStatus;
    }

    private function statusText(string $status): string
    {
        return [
            'draft' => '草稿',
            'preparing' => '筹备中',
            'active' => '已启用',
            'maintenance' => '维护中',
            'paused' => '已停用',
            'closed' => '已关闭',
        ][$status] ?? $status;
    }

    private function openStatusText(string $openStatus): string
    {
        return [
            'open' => '营业中',
            'closed' => '已打烊',
            'suspended' => '暂停营业',
        ][$openStatus] ?? $openStatus;
    }

    private function deviceOnlineStatusText(string $onlineStatus): string
    {
        return [
            'online' => '在线',
            'offline' => '离线',
        ][$onlineStatus] ?? '未知';
    }

    private function roomStateText(string $state): string
    {
        return [
            'IDLE' => '空闲',
            'RESERVED' => '已预约',
            'IN_USE' => '使用中',
            'WAIT_CLEAN' => '待清洁',
            'CLEANING' => '清洁中',
            'MAINTENANCE' => '维护中',
            'LOCKED' => '已锁定',
        ][$state] ?? $state;
    }

    private function channelLabelForStoreCenter(string $channel): string
    {
        return match ($channel) {
            'douyin_coupon', 'douyin' => '抖音团购',
            'meituan_coupon', 'meituan' => '美团团购',
            default => $channel,
        };
    }

    private function benefitTypeText(string $benefitType): string
    {
        return [
            'member_card' => '会员卡',
            'time_card' => '时长卡',
            'coupon' => '优惠券',
            'third_party_coupon' => '第三方团购券',
        ][$benefitType] ?? $benefitType;
    }

    private function benefitStatusText(string $status): string
    {
        return [
            'draft' => '草稿',
            'active' => '启用中',
            'disabled' => '已停用',
        ][$status] ?? $status;
    }

    private function benefitOrderStatusText(string $status): string
    {
        return [
            'draft' => '草稿',
            'pending' => '待处理',
            'wait_pay' => '待支付',
            'paid' => '已支付',
            'completed' => '已完成',
            'cancelled' => '已取消',
            'failed' => '失败',
        ][$status] ?? $status;
    }

    private function benefitOrderSourceText(string $sourceType): string
    {
        return [
            'purchase' => '购买',
            'free_claim' => '免费领取',
            'merchant_grant' => '商户发放',
            'third_party_verify' => '第三方验券发放',
        ][$sourceType] ?? $sourceType;
    }

    private function paymentChannelText(string $channel): string
    {
        return [
            'wechat' => '微信支付',
            'balance' => '余额支付',
            'cash' => '现金支付',
            'third_party' => '第三方渠道',
            'cashier' => '收银台',
            'app' => '用户端',
        ][$channel] ?? $channel;
    }

    private function grantStatusText(string $status): string
    {
        return [
            'pending' => '待发放',
            'success' => '发放成功',
            'failed' => '发放失败',
        ][$status] ?? $status;
    }

    private function rechargeOrderStatusText(string $status): string
    {
        return [
            'wait_pay' => '待支付',
            'paid' => '已支付',
            'cancelled' => '已取消',
            'closed' => '已关闭',
            'refunded' => '已退款',
            'failed' => '失败',
        ][$status] ?? $status;
    }

    private function rechargeRewardTypeText(string $rewardType): string
    {
        return [
            'gift_balance' => '赠送余额',
            'coupon' => '赠送优惠券',
            'member_card' => '赠送会员卡',
        ][$rewardType] ?? $rewardType;
    }

    private function boolValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }

    /**
     * @return list<int>
     */
    private function intList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn ($item): int => (int) $item, array_filter($value, static fn ($item): bool => is_numeric($item))));
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = array_map(
            static fn ($item): ?string => is_scalar($item) ? trim((string) $item) : null,
            $value
        );

        return array_values(array_filter($items, static fn (?string $item): bool => $item !== null && $item !== ''));
    }

    private function decimalString(mixed $value): string
    {
        return number_format((float) ($value ?? 0), 2, '.', '');
    }

    /**
     * @param array<string, mixed>|null $matched
     */
    private function priceSummaryText(?array $matched): string
    {
        if ($matched === null) {
            return '当前门店暂无生效价格配置。';
        }

        $rawScope = (string) ($matched['scope']['scope_type'] ?? 'store');
        $rawStatus = (string) ($matched['current_status'] ?? 'unknown');
        $scope = [
            'platform' => '平台',
            'franchisee' => '加盟商',
            'store' => '门店',
        ][$rawScope] ?? $rawScope;
        $version = (string) ($matched['version_no'] ?? '未命名版本');
        $status = [
            'active' => '生效中',
            'scheduled' => '待生效',
            'expired' => '已过期',
            'draft' => '草稿',
        ][$rawStatus] ?? $rawStatus;

        return sprintf('命中%s价格配置：%s（%s）。', $scope, $version, $status);
    }
    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }

    /**
     * @return list<string>
     */
    private function normalizeStoreTypes(mixed $value): array
    {
        $decoded = $this->decodeJson($value);

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_map(static fn ($item): string => (string) $item, $decoded));
    }

    private function shouldUseLegacyPreview(): bool
    {
        if (! $this->legacyPreview()->hasLegacyStoreData()) {
            return false;
        }

        if (! Schema::hasTable('stores') || ! Schema::hasTable('franchisees') || ! Schema::hasTable('store_profiles')) {
            return true;
        }

        if (! Schema::hasTable('devices')) {
            return true;
        }

        return DB::table('stores')->count() === 0
            || DB::table('franchisees')->count() === 0;
    }

    private function legacyPreview(): LegacyAdminPreviewRepository
    {
        return $this->legacyAdminPreviewRepository ?? app(LegacyAdminPreviewRepository::class);
    }
}
