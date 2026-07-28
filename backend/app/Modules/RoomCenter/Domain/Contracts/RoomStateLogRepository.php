<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\RoomStateLog;

interface RoomStateLogRepository
{
    public function append(RoomStateLog $log): RoomStateLog;

    /**
     * @return list<RoomStateLog>
     */
    public function listByRoomId(int $roomId): array;
}
