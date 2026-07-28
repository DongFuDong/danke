<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Application\Mappers;

use App\Modules\RoomCenter\Application\Mappers\LegacyCarportMapper;
use App\Modules\RoomCenter\Domain\Enums\RoomPublishStatus;
use App\Modules\RoomCenter\Domain\Enums\RoomSizeType;
use App\Modules\RoomCenter\Domain\Enums\RoomType;
use PHPUnit\Framework\TestCase;

class LegacyCarportRoomMasterMapperTest extends TestCase
{
    public function test_mapper_outputs_room_room_type_images_and_tag_bundle(): void
    {
        $mapper = new LegacyCarportMapper();

        $payload = $mapper->mapAggregate(
            [
                'id' => 88,
                'store_id' => 9,
                'carport_cate_id' => 77,
                'carport_code' => 'A01',
                'carport_name' => 'A01',
                'type' => 1,
                'is_show' => 1,
                'status' => 0,
                'specs' => '1,2',
                'spec_names' => 'window,independent aircon',
                'pic' => '/g1.png,/g2.png',
                'cover' => '/cover.png',
                'covers' => '/list.png',
            ],
            [
                'id' => 77,
                'store_id' => 9,
                'name' => 'Billiards Small',
                'type' => 1,
                'room_type' => 1,
                'status' => 1,
                'base_time' => 60,
                'base_price' => '88.00',
            ]
        );

        $this->assertSame(88, $payload['room']['legacy_carport_id']);
        $this->assertSame('A01', $payload['room']['code']);
        $this->assertSame(RoomType::BILLIARDS->value, $payload['room']['business_type']);
        $this->assertSame(RoomPublishStatus::PUBLISHED->value, $payload['room']['status']);
        $this->assertSame(RoomSizeType::SMALL->value, $payload['room_type']['size_type']);
        $this->assertCount(4, $payload['images']);
        $this->assertCount(2, $payload['tag_bundle']['tags']);
        $this->assertCount(2, $payload['tag_bundle']['relations']);
    }

    public function test_mapper_keeps_runtime_room_state_outside_room_master_and_separates_price_fields(): void
    {
        $mapper = new LegacyCarportMapper();

        $payload = $mapper->mapAggregate(
            [
                'id' => 99,
                'store_id' => 3,
                'carport_cate_id' => 18,
                'carport_code' => 'VIP-01',
                'carport_name' => 'VIP-01',
                'type' => 2,
                'is_show' => 2,
                'status' => 4,
                'specs' => 'aircon,window',
                'spec_names' => 'aircon,window side',
            ],
            [
                'id' => 18,
                'store_id' => 3,
                'name' => 'Chess Large',
                'type' => 2,
                'room_type' => 3,
                'status' => 1,
                'base_time' => 90,
                'base_price' => '168.00',
                'over_price' => '60.00',
                'yajin' => '300.00',
            ]
        );

        $this->assertSame(RoomType::CHESS_CARD->value, $payload['room']['business_type']);
        $this->assertSame(RoomPublishStatus::UNLISTED->value, $payload['room']['status']);
        $this->assertSame(4, $payload['room']['decision_meta']['legacy_room_state_code']);
        $this->assertArrayNotHasKey('orders_id', $payload['room']);
        $this->assertArrayNotHasKey('base_price', $payload['room_type']);
        $this->assertSame('168.00', $payload['room_type']['display_meta']['legacy_base_price']);
        $this->assertSame('60.00', $payload['room_type']['display_meta']['legacy_over_price']);
        $this->assertSame('300.00', $payload['room_type']['display_meta']['legacy_yajin']);
        $this->assertSame('legacy-spec-aircon', $payload['tag_bundle']['tags'][0]['code']);
        $this->assertSame('aircon', $payload['tag_bundle']['tags'][0]['name']);
    }

    public function test_mapper_supports_future_entertainment_space_default_type(): void
    {
        $mapper = new LegacyCarportMapper();

        $room = $mapper->mapRoomRow([
            'id' => 1,
            'store_id' => 2,
            'carport_cate_id' => 3,
            'carport_name' => 'Free Zone',
            'type' => 999,
            'is_show' => 0,
        ]);

        $this->assertSame(RoomType::ENTERTAINMENT_SPACE->value, $room['business_type']);
        $this->assertSame(RoomPublishStatus::DRAFT->value, $room['status']);
    }
}
