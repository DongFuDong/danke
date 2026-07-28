<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Domain\Policies\RoomPublishPolicy;

class RoomApplicationService
{
    public function __construct(
        private readonly RoomQueryService $roomQueryService,
        private readonly RoomCategoryService $roomCategoryService,
        private readonly RoomPublishPolicy $roomPublishPolicy,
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
    public function publicShow(int $roomId): array
    {
        return $this->detailPayload('public.show', $roomId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function adminIndex(array $filters = []): array
    {
        return $this->payload('admin.index', $filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function adminShow(int $roomId): array
    {
        return $this->detailPayload('admin.show', $roomId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function merchantIndex(array $filters = []): array
    {
        return $this->payload('merchant.index', $filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function merchantShow(int $roomId): array
    {
        return $this->detailPayload('merchant.show', $roomId);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function payload(string $scene, array $filters): array
    {
        return [
            'module' => 'RoomCenter',
            'scene' => $scene,
            'status' => 'placeholder',
            'filters' => $this->roomQueryService->normalizeFilters($filters),
            'supported_room_types' => $this->roomCategoryService->supportedRoomTypes(),
            'publish_status_is_not_room_state' => true,
            'message' => 'RoomCenter module skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(string $scene, int $roomId): array
    {
        return [
            'module' => 'RoomCenter',
            'scene' => $scene,
            'status' => 'placeholder',
            'room_id' => $roomId,
            'publish_policy' => $this->roomPublishPolicy->describe(),
            'message' => 'RoomCenter detail skeleton is ready.',
        ];
    }
}
