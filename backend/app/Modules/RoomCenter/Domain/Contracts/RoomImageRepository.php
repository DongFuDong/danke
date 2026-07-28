<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\RoomImage;

interface RoomImageRepository
{
    /**
     * @return list<RoomImage>
     */
    public function listByRoomId(int $roomId): array;

    /**
     * @param list<RoomImage> $images
     */
    public function saveBatch(array $images): void;
}
