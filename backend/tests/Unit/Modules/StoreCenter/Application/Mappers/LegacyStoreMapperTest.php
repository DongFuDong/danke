<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\StoreCenter\Application\Mappers;

use App\Modules\StoreCenter\Application\Mappers\LegacyStoreMapper;
use App\Modules\StoreCenter\Domain\Enums\StoreStatus;
use PHPUnit\Framework\TestCase;

class LegacyStoreMapperTest extends TestCase
{
    public function test_mapper_converts_legacy_store_and_picture_rows_into_store_center_payload(): void
    {
        $mapper = new LegacyStoreMapper();

        $payload = $mapper->mapAggregate(
            [
                'id' => 88,
                'com_id' => 9001,
                'store_name' => 'North Store',
                'status' => 2,
                'type' => '1,2',
                'phone' => '13800000000',
                'lat' => '30.1234567',
                'lng' => '120.7654321',
                'tq_book_flag' => 1,
                'qp_book_flag' => 0,
                'use_recharge' => 1,
                'tq_business_time_flag' => 1,
                'tq_business_start' => '09:00:00',
                'tq_business_end' => '23:00:00',
                'qp_business_time_flag' => 1,
                'qp_business_start' => '10:00:00',
                'qp_business_end' => '02:00:00',
                'douyin_store_id' => 'dy-001',
                'mt_store_id' => 'mt-002',
                'address' => 'Test Road 100',
            ],
            [
                ['id' => 1, 'type' => 0, 'path' => '/images/storefront.png', 'is_cover' => 1],
                ['id' => 2, 'type' => 1, 'path' => '/images/map-guide.png', 'is_cover' => 0],
            ]
        );

        $this->assertSame(88, $payload['store']['legacy_store_id']);
        $this->assertSame(9001, $payload['store']['franchisee_id']);
        $this->assertSame(StoreStatus::ACTIVE->value, $payload['store']['status']);
        $this->assertSame(['table_tennis', 'chess_card'], $payload['store']['store_types']);
        $this->assertSame('table_tennis', $payload['business_hours'][0]['business_type']);
        $this->assertTrue($payload['business_hours'][1]['cross_day']);
        $this->assertSame('storefront', $payload['images'][0]['image_type']);
        $this->assertSame('map_guide', $payload['images'][1]['image_type']);
        $this->assertCount(2, $payload['third_party_bindings']);
    }

    public function test_mapper_uses_enum_for_legacy_status_mapping(): void
    {
        $mapper = new LegacyStoreMapper();

        $this->assertSame(StoreStatus::MAINTENANCE, $mapper->mapStatus(1));
        $this->assertSame(StoreStatus::ACTIVE, $mapper->mapStatus(2));
        $this->assertSame(StoreStatus::PAUSED, $mapper->mapStatus(3));
        $this->assertSame(StoreStatus::DRAFT, $mapper->mapStatus(99));
    }
}
