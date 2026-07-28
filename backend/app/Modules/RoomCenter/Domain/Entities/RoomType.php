<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

use App\Modules\RoomCenter\Domain\Enums\RoomSizeType;
use App\Modules\RoomCenter\Domain\Enums\RoomType as BusinessRoomType;

final readonly class RoomType
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $name,
        public BusinessRoomType $businessType,
        public RoomSizeType $sizeType,
        public ?string $code = null,
        public ?string $description = null,
        public bool $enabledFlag = true,
        public int $sort = 0,
        public ?int $legacyRoomTypeId = null,
        public ?array $displayMeta = null,
    ) {
    }
}
