<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

final readonly class RoomFacilityRelation
{
    public function __construct(
        public ?int $id,
        public int $roomId,
        public int $facilityId,
        public int $sortOrder = 0,
        public ?array $meta = null,
    ) {
    }
}
