<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\RoomFacilityRelation;

interface RoomFacilityRelationRepository
{
    /**
     * @return list<RoomFacilityRelation>
     */
    public function listByRoomId(int $roomId): array;

    /**
     * @param list<RoomFacilityRelation> $relations
     */
    public function saveBatch(array $relations): void;
}
