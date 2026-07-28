<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

use App\Modules\RoomCenter\Domain\Enums\RoomSizeType;
use App\Modules\RoomCenter\Domain\Enums\RoomType;

final readonly class RoomCategory
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $name,
        public RoomType $roomType,
        public RoomSizeType $roomSizeType,
        public string $status = 'draft',
        public ?int $legacyCategoryId = null,
        public int $sortOrder = 0,
        public ?array $meta = null,
    ) {
    }
}
