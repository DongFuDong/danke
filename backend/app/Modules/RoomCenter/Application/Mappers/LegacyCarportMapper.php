<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Mappers;

use App\Modules\RoomCenter\Domain\Enums\RoomPublishStatus;
use App\Modules\RoomCenter\Domain\Enums\RoomSizeType;
use App\Modules\RoomCenter\Domain\Enums\RoomType;

class LegacyCarportMapper
{
    /**
     * Legacy hy_carport full mapping notes:
     * - hy_carport.id -> rooms.legacy_carport_id
     * - hy_carport.store_id -> rooms.store_id
     * - hy_carport.carport_cate_id -> rooms.room_type_id
     * - hy_carport.carport_name -> rooms.name
     * - hy_carport.type -> room_types.business_type
     * - hy_carport.status belongs to runtime room state and must not map into publish_status
     * - hy_carport.specs / spec_names -> room_tag_relations + room_tags
     * - hy_carport.pic / cover / covers -> room_images
     * - hy_carport.orders_id stays out of RoomCenter aggregate and belongs to runtime/order projection
     * - hy_carport.scene_id / qr stay out of RoomCenter aggregate and belong to QR/device projections
     *
     * Legacy hy_carport_cate full mapping notes:
     * - hy_carport_cate.id -> room_types.legacy_room_type_id
     * - hy_carport_cate.store_id -> room_types.store_id
     * - hy_carport_cate.name -> room_types.name
     * - hy_carport_cate.type -> room_types.business_type
     * - hy_carport_cate.room_type -> room_types.size_type
     * - hy_carport_cate.base_time/base_price/over_price/yajin do not belong to room_types and must move to price-rule aggregates
     */

    /**
     * @param array<string, mixed> $legacyCarport
     * @return array<string, mixed>
     */
    public function mapRoomRow(array $legacyCarport): array
    {
        return [
            'legacy_carport_id' => $this->intOrNull($legacyCarport['id'] ?? null),
            'store_id' => $this->intOrNull($legacyCarport['store_id'] ?? null),
            'room_type_id' => $this->intOrNull($legacyCarport['carport_cate_id'] ?? null) ?? 0,
            'code' => $this->stringOrNull($legacyCarport['carport_code'] ?? null),
            'name' => $this->stringOrNull($legacyCarport['carport_name'] ?? null),
            'business_type' => $this->mapRoomType($legacyCarport['type'] ?? null)->value,
            'status' => $this->mapPublishStatus($legacyCarport['is_show'] ?? null)->value,
            'capacity' => $this->intOrNull($legacyCarport['capacity'] ?? 1) ?? 1,
            'sort' => $this->intOrNull($legacyCarport['sort'] ?? 0) ?? 0,
            'enabled_flag' => $this->isEnabled($legacyCarport),
            'display_meta' => [
                'legacy_cover' => $this->stringOrNull($legacyCarport['cover'] ?? null),
                'legacy_list_cover' => $this->stringOrNull($legacyCarport['covers'] ?? null),
                'legacy_spec_names' => $this->stringOrNull($legacyCarport['spec_names'] ?? null),
            ],
            'decision_meta' => [
                'legacy_room_state_code' => $this->intOrNull($legacyCarport['status'] ?? null),
                'legacy_specs' => $this->stringOrNull($legacyCarport['specs'] ?? null),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyCategory
     * @return array<string, mixed>
     */
    public function mapRoomTypeRow(array $legacyCategory): array
    {
        return [
            'legacy_room_type_id' => $this->intOrNull($legacyCategory['id'] ?? null),
            'store_id' => $this->intOrNull($legacyCategory['store_id'] ?? null),
            'name' => $this->stringOrNull($legacyCategory['name'] ?? null),
            'code' => $this->stringOrNull($legacyCategory['code'] ?? null),
            'business_type' => $this->mapRoomType($legacyCategory['type'] ?? null)->value,
            'size_type' => $this->mapRoomSizeType($legacyCategory['room_type'] ?? null)->value,
            'description' => $this->stringOrNull($legacyCategory['description'] ?? null),
            'sort' => $this->intOrNull($legacyCategory['sort'] ?? 0) ?? 0,
            'enabled_flag' => $this->normalizeCategoryStatus($legacyCategory['status'] ?? null) === 'active',
            'display_meta' => [
                'legacy_base_time' => $this->intOrNull($legacyCategory['base_time'] ?? null),
                'legacy_base_price' => $this->stringOrNull($legacyCategory['base_price'] ?? null),
                'legacy_over_price' => $this->stringOrNull($legacyCategory['over_price'] ?? null),
                'legacy_yajin' => $this->stringOrNull($legacyCategory['yajin'] ?? null),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyCarport
     * @return list<array<string, mixed>>
     */
    public function mapImageRows(array $legacyCarport): array
    {
        $images = [];

        foreach ($this->splitCsv($legacyCarport['pic'] ?? null) as $index => $path) {
            $images[] = [
                'image_type' => 'gallery',
                'image_url' => $path,
                'sort_order' => $index,
                'is_primary' => false,
            ];
        }

        $cover = $this->stringOrNull($legacyCarport['cover'] ?? null);
        if ($cover !== null) {
            $images[] = [
                'image_type' => 'cover',
                'image_url' => $cover,
                'sort_order' => 0,
                'is_primary' => true,
            ];
        }

        foreach ($this->splitCsv($legacyCarport['covers'] ?? null) as $index => $list) {
            $images[] = [
                'image_type' => 'list',
                'image_url' => $list,
                'sort_order' => $index,
                'is_primary' => false,
            ];
        }

        return $images;
    }

    /**
     * @param array<string, mixed> $legacyCarport
     * @return array{tags:list<array<string, mixed>>, relations:list<array<string, mixed>>}
     */
    public function mapTagBundle(array $legacyCarport): array
    {
        $ids = $this->splitCsv($legacyCarport['specs'] ?? null);
        $names = $this->splitCsv($legacyCarport['spec_names'] ?? null);

        $tags = [];
        $relations = [];
        $count = max(count($ids), count($names));

        for ($index = 0; $index < $count; $index++) {
            $rawId = $ids[$index] ?? null;
            $rawName = $names[$index] ?? null;

            if ($rawId === null && $rawName === null) {
                continue;
            }

            $code = $rawId !== null ? 'legacy-spec-' . preg_replace('/[^0-9a-zA-Z_-]/', '', $rawId) : 'legacy-spec-name-' . $index;
            $name = $rawName ?? $rawId ?? ('Facility ' . ($index + 1));

            $tags[] = [
                'code' => $code,
                'name' => $name,
                'tag_group' => 'legacy_spec',
                'enabled_flag' => true,
            ];

            $relations[] = [
                'tag_code' => $code,
                'sort' => $index,
            ];
        }

        return [
            'tags' => $tags,
            'relations' => $relations,
        ];
    }

    /**
     * @param array<string, mixed> $legacyCarport
     * @param array<string, mixed> $legacyCategory
     * @return array<string, mixed>
     */
    public function mapAggregate(array $legacyCarport, array $legacyCategory): array
    {
        return [
            'room' => $this->mapRoomRow($legacyCarport),
            'room_type' => $this->mapRoomTypeRow($legacyCategory),
            'images' => $this->mapImageRows($legacyCarport),
            'tag_bundle' => $this->mapTagBundle($legacyCarport),
        ];
    }

    public function mapRoomType(mixed $legacyType): RoomType
    {
        return match ((string) $legacyType) {
            '1' => RoomType::BILLIARDS,
            '2' => RoomType::CHESS_CARD,
            default => RoomType::ENTERTAINMENT_SPACE,
        };
    }

    public function mapRoomSizeType(mixed $legacySizeType): RoomSizeType
    {
        return match ((string) $legacySizeType) {
            '1' => RoomSizeType::SMALL,
            '2' => RoomSizeType::MEDIUM,
            '3' => RoomSizeType::LARGE,
            default => RoomSizeType::STANDARD,
        };
    }

    public function mapPublishStatus(mixed $legacyVisibleFlag): RoomPublishStatus
    {
        return match ($this->intOrNull($legacyVisibleFlag)) {
            1 => RoomPublishStatus::PUBLISHED,
            2 => RoomPublishStatus::UNLISTED,
            default => RoomPublishStatus::DRAFT,
        };
    }

    private function normalizeCategoryStatus(mixed $legacyStatus): string
    {
        return match ($this->intOrNull($legacyStatus)) {
            1 => 'active',
            0 => 'disabled',
            default => 'draft',
        };
    }

    private function isEnabled(array $legacyCarport): bool
    {
        $status = $this->intOrNull($legacyCarport['status'] ?? null);

        return ! in_array($status, [2, 3, 4], true);
    }

    /**
     * @return list<string>
     */
    private function splitCsv(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        $parts = explode(',', (string) $value);

        return array_values(array_filter(array_map(
            static fn (string $item): string => trim($item),
            $parts
        ), static fn (string $item): bool => $item !== ''));
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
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
