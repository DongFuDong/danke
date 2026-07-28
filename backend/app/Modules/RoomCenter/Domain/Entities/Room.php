<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

use App\Modules\RoomCenter\Domain\Enums\RoomType as BusinessRoomType;

final readonly class Room
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public int $roomTypeId,
        public string $name,
        public BusinessRoomType $businessType,
        public string $status = 'draft',
        public ?int $legacyCarportId = null,
        public ?string $code = null,
        public int $capacity = 1,
        public int $sort = 0,
        public bool $enabledFlag = true,
        public ?array $displayMeta = null,
        public ?array $decisionMeta = null,
    ) {
    }
}
