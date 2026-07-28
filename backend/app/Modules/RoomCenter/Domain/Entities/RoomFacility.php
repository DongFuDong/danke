<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Entities;

final readonly class RoomFacility
{
    public function __construct(
        public ?int $id,
        public string $code,
        public string $name,
        public string $facilityGroup = 'general',
        public string $status = 'active',
        public ?array $meta = null,
    ) {
    }
}
