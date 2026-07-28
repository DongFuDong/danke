<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Domain\Entities;

use App\Modules\RoomCenter\Domain\Entities\Room;
use App\Modules\RoomCenter\Domain\Entities\RoomTag;
use App\Modules\RoomCenter\Domain\Entities\RoomTagRelation;
use App\Modules\RoomCenter\Domain\Entities\RoomType;
use App\Modules\RoomCenter\Domain\Enums\RoomSizeType;
use App\Modules\RoomCenter\Domain\Enums\RoomType as BusinessRoomType;
use PHPUnit\Framework\TestCase;

class RoomMasterDataEntitiesTest extends TestCase
{
    public function test_room_entity_keeps_master_data_boundary_clear(): void
    {
        $room = new Room(
            id: 1,
            storeId: 10,
            roomTypeId: 20,
            name: 'A01',
            businessType: BusinessRoomType::BILLIARDS,
            status: 'published',
            legacyCarportId: 99,
            code: 'A01',
            capacity: 6,
            sort: 1,
            enabledFlag: true,
            displayMeta: ['cover' => '/cover.png'],
            decisionMeta: ['gender_limit' => 'mixed']
        );

        $this->assertSame(10, $room->storeId);
        $this->assertSame(20, $room->roomTypeId);
        $this->assertSame(BusinessRoomType::BILLIARDS, $room->businessType);
        $this->assertArrayHasKey('cover', $room->displayMeta ?? []);
        $this->assertArrayHasKey('gender_limit', $room->decisionMeta ?? []);
        $this->assertFalse(property_exists($room, 'currentOrderId'));
        $this->assertFalse(property_exists($room, 'price'));
        $this->assertFalse(property_exists($room, 'deviceId'));
    }

    public function test_room_type_tag_and_relation_entities_hold_expected_master_fields(): void
    {
        $roomType = new RoomType(
            id: 2,
            storeId: 10,
            name: 'Billiards Small',
            businessType: BusinessRoomType::BILLIARDS,
            sizeType: RoomSizeType::SMALL,
            code: 'billiards-small',
            description: 'Fits 2-4 guests',
            enabledFlag: true,
            sort: 2,
            legacyRoomTypeId: 200,
            displayMeta: ['subtitle' => 'Standard small room']
        );

        $tag = new RoomTag(
            id: 3,
            code: 'window',
            name: 'Window',
            tagGroup: 'feature',
            enabledFlag: true,
            sort: 0,
            displayMeta: ['icon' => 'window']
        );

        $relation = new RoomTagRelation(
            id: 4,
            roomId: 1,
            roomTagId: 3,
            sort: 0,
            displayMeta: ['highlight' => true]
        );

        $this->assertSame(RoomSizeType::SMALL, $roomType->sizeType);
        $this->assertSame('feature', $tag->tagGroup);
        $this->assertSame(1, $relation->roomId);
        $this->assertSame(3, $relation->roomTagId);
    }
}
