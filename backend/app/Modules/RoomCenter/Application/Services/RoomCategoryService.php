<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Domain\Enums\RoomType;

class RoomCategoryService
{
    /**
     * @return list<string>
     */
    public function supportedRoomTypes(): array
    {
        return array_map(
            static fn (RoomType $type): string => $type->value,
            RoomType::cases()
        );
    }
}
