<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PricingCenter\Application\Mappers;

use App\Modules\PricingCenter\Application\Mappers\LegacyStorePriceMapper;
use PHPUnit\Framework\TestCase;

class LegacyStorePriceMapperTest extends TestCase
{
    public function test_mapper_outputs_store_package_price_shape(): void
    {
        $mapper = new LegacyStorePriceMapper();

        $mapped = $mapper->map([
            'id' => 801,
            'store_id' => 12,
            'type' => 2,
            'plan_name' => '棋牌三小时套餐',
            'plan_time' => 180,
            'plan_price' => '88.00',
            'status' => 1,
        ]);

        $this->assertSame('store', $mapped['scope_type']);
        $this->assertSame(12, $mapped['store_id']);
        $this->assertSame('chess_card', $mapped['business_type']);
        $this->assertSame(180, $mapped['duration_minutes']);
        $this->assertSame('88.00', $mapped['sale_price']);
        $this->assertTrue($mapped['enabled']);
        $this->assertSame(801, $mapped['legacy_store_price_id']);
    }
}
