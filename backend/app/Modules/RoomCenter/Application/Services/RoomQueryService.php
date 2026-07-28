<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Domain\Contracts\RoomStatusProjectionRepository;

class RoomQueryService
{
    public function __construct(
        private readonly ?RoomStatusProjectionRepository $roomStatusProjectionRepository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function normalizeFilters(array $filters): array
    {
        return [
            'store_id' => isset($filters['store_id']) ? (int) $filters['store_id'] : null,
            'category_id' => isset($filters['category_id']) ? (int) $filters['category_id'] : null,
            'room_type' => isset($filters['room_type']) ? (string) $filters['room_type'] : null,
            'publish_status' => isset($filters['publish_status']) ? (string) $filters['publish_status'] : null,
            'keyword' => isset($filters['keyword']) ? trim((string) $filters['keyword']) : null,
        ];
    }

    /**
     * Board and room-list views must read current runtime state from `room_status_projections`,
     * not from the static room aggregate table.
     *
     * @param array<string, mixed> $filters
     * @return array{source_table: string, items: list<mixed>}
     */
    public function listCurrentStatuses(array $filters = []): array
    {
        return [
            'source_table' => 'room_status_projections',
            'items' => $this->roomStatusProjectionRepository?->search($filters) ?? [],
        ];
    }
}
