<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

final readonly class RoomTag
{
    public function __construct(
        public ?int $id,
        public string $code,
        public string $name,
        public string $tagGroup = 'general',
        public bool $enabledFlag = true,
        public int $sort = 0,
        public ?array $displayMeta = null,
    ) {
    }
}
