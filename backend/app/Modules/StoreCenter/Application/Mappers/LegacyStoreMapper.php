<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Application\Mappers;

use App\Modules\StoreCenter\Domain\Enums\StoreImageType;
use App\Modules\StoreCenter\Domain\Enums\StoreStatus;

class LegacyStoreMapper
{
    /**
     * @param array<string, mixed> $legacyStore
     * @return array<string, mixed>
     */
    public function mapStoreRow(array $legacyStore): array
    {
        return [
            'legacy_store_id' => $this->intOrNull($legacyStore['id'] ?? null),
            'franchisee_id' => $this->intOrNull($legacyStore['com_id'] ?? null),
            'name' => $this->stringOrNull($legacyStore['store_name'] ?? null),
            'status' => $this->mapStatus($legacyStore['status'] ?? null)->value,
            'primary_business_type' => $this->primaryBusinessType($legacyStore['type'] ?? null),
            'store_types' => $this->storeTypes($legacyStore['type'] ?? null),
            'contact_name' => $this->stringOrNull($legacyStore['contact_name'] ?? null),
            'contact_mobile' => $this->stringOrNull($legacyStore['phone'] ?? $legacyStore['mobile'] ?? null),
            'geo_lat' => $this->decimalOrNull($legacyStore['lat'] ?? null),
            'geo_lng' => $this->decimalOrNull($legacyStore['lng'] ?? null),
            'renewed_at' => $this->stringOrNull($legacyStore['renewed_at'] ?? null),
            'expired_at' => $this->stringOrNull($legacyStore['expired_at'] ?? null),
            'meta' => [
                'legacy_status_code' => $this->intOrNull($legacyStore['status'] ?? null),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyStore
     * @return array<string, mixed>
     */
    public function mapProfileRow(array $legacyStore): array
    {
        return [
            'display_name' => $this->stringOrNull($legacyStore['store_name'] ?? null),
            'short_name' => $this->stringOrNull($legacyStore['short_name'] ?? null),
            'service_phone' => $this->stringOrNull($legacyStore['phone'] ?? $legacyStore['mobile'] ?? null),
            'province' => $this->stringOrNull($legacyStore['province'] ?? null),
            'city' => $this->stringOrNull($legacyStore['city'] ?? null),
            'district' => $this->stringOrNull($legacyStore['district'] ?? null),
            'address_line' => $this->stringOrNull($legacyStore['address'] ?? null),
            'description' => $this->stringOrNull($legacyStore['desc'] ?? $legacyStore['description'] ?? null),
            'notice' => $this->stringOrNull($legacyStore['notice'] ?? $legacyStore['notice_content'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $legacyStore
     * @return list<array<string, mixed>>
     */
    public function mapFeatureFlags(array $legacyStore): array
    {
        return [
            $this->featureFlag('table_tennis', 'booking.enabled', (bool) ($legacyStore['tq_book_flag'] ?? false)),
            $this->featureFlag('chess_card', 'booking.enabled', (bool) ($legacyStore['qp_book_flag'] ?? false)),
            $this->featureFlag('general', 'recharge.enabled', (bool) ($legacyStore['use_recharge'] ?? false)),
        ];
    }

    /**
     * @param array<string, mixed> $legacyStore
     * @return list<array<string, mixed>>
     */
    public function mapThirdPartyBindings(array $legacyStore): array
    {
        $bindings = [];

        if ($this->stringOrNull($legacyStore['douyin_store_id'] ?? null) !== null) {
            $bindings[] = [
                'channel' => 'douyin',
                'business_type' => 'general',
                'binding_status' => 'active',
                'external_store_id' => (string) $legacyStore['douyin_store_id'],
                'external_shop_id' => null,
                'external_org_id' => null,
            ];
        }

        if ($this->stringOrNull($legacyStore['mt_store_id'] ?? null) !== null) {
            $bindings[] = [
                'channel' => 'meituan',
                'business_type' => 'general',
                'binding_status' => 'active',
                'external_store_id' => (string) $legacyStore['mt_store_id'],
                'external_shop_id' => null,
                'external_org_id' => null,
            ];
        }

        if ($this->stringOrNull($legacyStore['mj_org_id'] ?? null) !== null) {
            $bindings[] = [
                'channel' => 'mj',
                'business_type' => 'general',
                'binding_status' => 'active',
                'external_store_id' => null,
                'external_shop_id' => null,
                'external_org_id' => (string) $legacyStore['mj_org_id'],
            ];
        }

        return $bindings;
    }

    /**
     * @param array<string, mixed> $legacyStore
     * @return list<array<string, mixed>>
     */
    public function mapBusinessHours(array $legacyStore): array
    {
        return [
            [
                'business_type' => 'table_tennis',
                'enabled' => (bool) ($legacyStore['tq_business_time_flag'] ?? false),
                'start_time' => $this->stringOrNull($legacyStore['tq_business_start'] ?? null),
                'end_time' => $this->stringOrNull($legacyStore['tq_business_end'] ?? null),
                'cross_day' => $this->crossDay(
                    $this->stringOrNull($legacyStore['tq_business_start'] ?? null),
                    $this->stringOrNull($legacyStore['tq_business_end'] ?? null)
                ),
            ],
            [
                'business_type' => 'chess_card',
                'enabled' => (bool) ($legacyStore['qp_business_time_flag'] ?? false),
                'start_time' => $this->stringOrNull($legacyStore['qp_business_start'] ?? null),
                'end_time' => $this->stringOrNull($legacyStore['qp_business_end'] ?? null),
                'cross_day' => $this->crossDay(
                    $this->stringOrNull($legacyStore['qp_business_start'] ?? null),
                    $this->stringOrNull($legacyStore['qp_business_end'] ?? null)
                ),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $legacyPictures
     * @return list<array<string, mixed>>
     */
    public function mapImageRows(array $legacyPictures): array
    {
        return array_map(function (array $legacyPicture): array {
            $legacyType = $this->intOrNull($legacyPicture['type'] ?? null);

            return [
                'legacy_store_pic_id' => $this->intOrNull($legacyPicture['id'] ?? null),
                'image_type' => $this->mapImageType($legacyType)->value,
                'image_url' => $this->stringOrNull($legacyPicture['path'] ?? $legacyPicture['url'] ?? null),
                'sort_order' => $this->intOrNull($legacyPicture['sort'] ?? 0) ?? 0,
                'is_cover' => (bool) ($legacyPicture['is_cover'] ?? false),
            ];
        }, $legacyPictures);
    }

    /**
     * @param array<string, mixed> $legacyStore
     * @param list<array<string, mixed>> $legacyPictures
     * @return array<string, mixed>
     */
    public function mapAggregate(array $legacyStore, array $legacyPictures = []): array
    {
        return [
            'store' => $this->mapStoreRow($legacyStore),
            'profile' => $this->mapProfileRow($legacyStore),
            'feature_flags' => $this->mapFeatureFlags($legacyStore),
            'third_party_bindings' => $this->mapThirdPartyBindings($legacyStore),
            'business_hours' => $this->mapBusinessHours($legacyStore),
            'images' => $this->mapImageRows($legacyPictures),
        ];
    }

    public function mapStatus(mixed $legacyStatus): StoreStatus
    {
        return match ($this->intOrNull($legacyStatus)) {
            1 => StoreStatus::MAINTENANCE,
            2 => StoreStatus::ACTIVE,
            3 => StoreStatus::PAUSED,
            default => StoreStatus::DRAFT,
        };
    }

    public function mapImageType(?int $legacyType): StoreImageType
    {
        return match ($legacyType) {
            1 => StoreImageType::MAP_GUIDE,
            default => StoreImageType::STOREFRONT,
        };
    }

    private function primaryBusinessType(mixed $legacyType): string
    {
        $storeTypes = $this->storeTypes($legacyType);

        return $storeTypes[0] ?? 'general';
    }

    /**
     * @return list<string>
     */
    private function storeTypes(mixed $legacyType): array
    {
        if ($legacyType === null || $legacyType === '') {
            return ['general'];
        }

        $rawTypes = is_array($legacyType)
            ? $legacyType
            : explode(',', (string) $legacyType);

        $mapped = [];

        foreach ($rawTypes as $type) {
            $normalized = trim((string) $type);

            if ($normalized === '1') {
                $mapped[] = 'table_tennis';
                continue;
            }

            if ($normalized === '2') {
                $mapped[] = 'chess_card';
                continue;
            }
        }

        return $mapped === [] ? ['general'] : array_values(array_unique($mapped));
    }

    /**
     * @return array<string, mixed>
     */
    private function featureFlag(string $businessType, string $featureCode, bool $enabled): array
    {
        return [
            'business_type' => $businessType,
            'feature_code' => $featureCode,
            'enabled' => $enabled,
            'source' => 'legacy',
        ];
    }

    private function crossDay(?string $startTime, ?string $endTime): bool
    {
        if ($startTime === null || $endTime === null) {
            return false;
        }

        return strcmp($endTime, $startTime) < 0;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function decimalOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
