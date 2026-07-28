<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

final readonly class RoomTagRelation
{
    public function __construct(
        public ?int $id,
        public int $roomId,
        public int $roomTagId,
        public int $sort = 0,
        public ?array $displayMeta = null,
    ) {
    }
}
