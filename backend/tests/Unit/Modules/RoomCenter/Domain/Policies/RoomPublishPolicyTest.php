<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RoomCenter\Domain\Policies;

use App\Modules\RoomCenter\Domain\Entities\Room;
use App\Modules\RoomCenter\Domain\Enums\RoomPublishStatus;
use App\Modules\RoomCenter\Domain\Enums\RoomType;
use App\Modules\RoomCenter\Domain\Policies\RoomPublishPolicy;
use PHPUnit\Framework\TestCase;

class RoomPublishPolicyTest extends TestCase
{
    public function test_policy_requires_category_and_valid_price_rules_before_publish(): void
    {
        $policy = new RoomPublishPolicy();
        $room = new Room(
            id: 1,
            storeId: 10,
            categoryId: 20,
            name: 'A01',
            roomType: RoomType::BILLIARDS,
            publishStatus: RoomPublishStatus::DRAFT,
        );

        $allowed = $policy->evaluate($room, true, true);
        $blocked = $policy->evaluate($room, true, false);

        $this->assertTrue($allowed['can_publish']);
        $this->assertFalse($blocked['can_publish']);
        $this->assertTrue($allowed['publish_status_is_not_room_state']);
    }

    public function test_policy_rejects_room_without_category_binding_even_if_other_checks_pass(): void
    {
        $policy = new RoomPublishPolicy();
        $room = new Room(
            id: 2,
            storeId: 10,
            categoryId: null,
            name: 'Walk-in',
            roomType: RoomType::ENTERTAINMENT_SPACE,
            publishStatus: RoomPublishStatus::DRAFT,
        );

        $result = $policy->evaluate($room, true, true);

        $this->assertFalse($result['can_publish']);
        $this->assertFalse($result['checks']['has_category_binding']);
        $this->assertTrue($result['checks']['has_usable_category']);
        $this->assertTrue($result['checks']['has_valid_price_rules']);
    }
}
