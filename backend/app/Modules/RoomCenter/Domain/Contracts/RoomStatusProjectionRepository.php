<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;

interface RoomStatusProjectionRepository
{
    public function findByRoomId(int $roomId): ?RoomStatusProjection;

    /**
     * Placeholder contract for SQL `for update` reads before state mutation.
     */
    public function findForUpdate(int $roomId): ?RoomStatusProjection;

    public function save(RoomStatusProjection $projection): RoomStatusProjection;

    /**
     * Board and room-list queries should read current state from `room_status_projections`.
     *
     * @param array<string, mixed> $filters
     * @return list<RoomStatusProjection>
     */
    public function search(array $filters = []): array;
}
