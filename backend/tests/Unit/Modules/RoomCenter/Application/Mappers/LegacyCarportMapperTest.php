<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RoomCenter\Application\Mappers;

use App\Modules\RoomCenter\Application\Mappers\LegacyCarportMapper;
use App\Modules\RoomCenter\Domain\Enums\RoomPublishStatus;
use App\Modules\RoomCenter\Domain\Enums\RoomSizeType;
use App\Modules\RoomCenter\Domain\Enums\RoomType;
use PHPUnit\Framework\TestCase;

class LegacyCarportMapperTest extends TestCase
{
    public function test_mapper_converts_legacy_carport_category_specs_and_images(): void
    {
        $mapper = new LegacyCarportMapper();

        $payload = $mapper->mapAggregate(
            [
                'id' => 88,
                'store_id' => 9,
                'carport_cate_id' => 77,
                'carport_name' => 'A01',
                'type' => 1,
                'is_show' => 1,
                'status' => 0,
                'specs' => '1,2',
                'spec_names' => '落地窗,独立空调',
                'pic' => '/g1.png,/g2.png',
                'cover' => '/cover.png',
                'covers' => '/list.png',
            ],
            [
                'id' => 77,
                'store_id' => 9,
                'name' => '台球小包',
                'type' => 1,
                'room_type' => 1,
                'status' => 1,
                'base_time' => 60,
                'base_price' => '88.00',
            ]
        );

        $this->assertSame(88, $payload['room']['legacy_carport_id']);
        $this->assertSame(RoomType::BILLIARDS->value, $payload['room']['room_type']);
        $this->assertSame(RoomPublishStatus::PUBLISHED->value, $payload['room']['publish_status']);
        $this->assertSame(RoomSizeType::SMALL->value, $payload['category']['room_size_type']);
        $this->assertCount(4, $payload['images']);
        $this->assertCount(2, $payload['facility_bundle']['facilities']);
        $this->assertCount(2, $payload['facility_bundle']['relations']);
    }

    public function test_mapper_keeps_runtime_room_state_outside_publish_status_and_separates_price_fields(): void
    {
        $mapper = new LegacyCarportMapper();

        $payload = $mapper->mapAggregate(
            [
                'id' => 99,
                'store_id' => 3,
                'carport_cate_id' => 18,
                'carport_name' => 'VIP-01',
                'type' => 2,
                'is_show' => 2,
                'status' => 4,
                'specs' => 'aircon,window',
                'spec_names' => '空调,窗边',
            ],
            [
                'id' => 18,
                'store_id' => 3,
                'name' => '棋牌大包',
                'type' => 2,
                'room_type' => 3,
                'status' => 1,
                'base_time' => 90,
                'base_price' => '168.00',
                'over_price' => '60.00',
                'yajin' => '300.00',
            ]
        );

        $this->assertSame(RoomType::CHESS_CARD->value, $payload['room']['room_type']);
        $this->assertSame(RoomPublishStatus::UNLISTED->value, $payload['room']['publish_status']);
        $this->assertSame(4, $payload['room']['meta']['legacy_room_state_code']);
        $this->assertArrayNotHasKey('status', $payload['room']);
        $this->assertArrayNotHasKey('base_price', $payload['category']);
        $this->assertSame('168.00', $payload['category']['meta']['legacy_base_price']);
        $this->assertSame('60.00', $payload['category']['meta']['legacy_over_price']);
        $this->assertSame('300.00', $payload['category']['meta']['legacy_yajin']);
        $this->assertSame('legacy-spec-aircon', $payload['facility_bundle']['facilities'][0]['code']);
        $this->assertSame('空调', $payload['facility_bundle']['facilities'][0]['name']);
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

        $this->assertSame(RoomType::ENTERTAINMENT_SPACE->value, $room['room_type']);
        $this->assertSame(RoomPublishStatus::DRAFT->value, $room['publish_status']);
    }
}
