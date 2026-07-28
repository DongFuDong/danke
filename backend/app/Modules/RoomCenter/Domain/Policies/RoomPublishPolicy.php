<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Policies;

use App\Modules\RoomCenter\Domain\Entities\Room;

class RoomPublishPolicy
{
    /**
     * Placeholder rule:
     * a room can be published only when it is bound to a usable category and already has valid price rules.
     *
     * @return array<string, mixed>
     */
    public function evaluate(
        Room $room,
        bool $hasUsableCategory,
        bool $hasValidPriceRules,
    ): array {
        return [
            'can_publish' => $room->roomTypeId > 0 && $hasUsableCategory && $hasValidPriceRules,
            'publish_status_is_not_room_state' => true,
            'checks' => [
                'has_room_type_binding' => $room->roomTypeId > 0,
                'has_usable_category' => $hasUsableCategory,
                'has_valid_price_rules' => $hasValidPriceRules,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return [
            'rule' => 'Room must bind a usable room type and have valid price rules before publication.',
            'publish_status_is_not_room_state' => true,
        ];
    }
}
