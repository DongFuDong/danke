<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Domain\Contracts\RoomRepository;
use App\Modules\RoomCenter\Domain\Contracts\RoomStatusProjectionRepository;
use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;

class RoomStateProjectionUpdater
{
    public function __construct(
        private readonly RoomStatusProjectionRepository $projectionRepository,
        private readonly RoomRepository $roomRepository,
    ) {
    }

    public function apply(RoomStateChanged $event): RoomStatusProjection
    {
        $projection = $this->projectionRepository->findByRoomId($event->roomId)
            ?? RoomStatusProjection::bootstrap($event->roomId, $event->storeId);

        $nextProjection = $projection->apply($event);

        return $this->projectionRepository->save($nextProjection);
    }
}
