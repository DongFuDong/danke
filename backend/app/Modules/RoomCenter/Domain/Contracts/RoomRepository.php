<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\Room;

interface RoomRepository
{
    public function findById(int $roomId): ?Room;

    public function findByLegacyCarportId(int $legacyCarportId): ?Room;

    /**
     * @param array<string, mixed> $filters
     * @return list<Room>
     */
    public function search(array $filters = []): array;

    public function save(Room $room): Room;
}
