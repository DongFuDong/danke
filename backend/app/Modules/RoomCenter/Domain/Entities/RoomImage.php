<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

final readonly class RoomImage
{
    public function __construct(
        public ?int $id,
        public int $roomId,
        public string $imageType,
        public string $imageUrl,
        public int $sortOrder = 0,
        public bool $isPrimary = false,
        public ?array $meta = null,
    ) {
    }
}
