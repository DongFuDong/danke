<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PricingCenter\Application\Mappers;

use App\Modules\PricingCenter\Application\Mappers\LegacyWashPriceMapper;
use PHPUnit\Framework\TestCase;

class LegacyWashPriceMapperTest extends TestCase
{
    public function test_mapper_outputs_old_wash_price_fields_into_price_rule_segment_shape(): void
    {
        $mapper = new LegacyWashPriceMapper();

        $mapped = $mapper->map([
            'id' => 501,
            'store_id' => 9,
            'carport_cate_id' => 77,
            'carport_id' => 0,
            'start' => '12:00:00',
            'end' => '00:00:00',
            'second_interval' => 43200,
            'price' => '19.80',
            'price_per_second' => '',
            'yajin' => '100.00',
            'min_spend' => '19.80',
            'min_spend_time' => 3600,
            'no_deposit_list' => '[1,2,3]',
            'base_price' => '0.00',
            'over_price' => '0.00',
            'type' => 2,
        ]);

        $this->assertSame('category', $mapped['rule']['scope_type']);
        $this->assertSame(77, $mapped['rule']['category_id']);
        $this->assertSame('12:00:00', $mapped['segment']['start_time']);
        $this->assertSame('00:00:00', $mapped['segment']['end_time']);
        $this->assertSame(43200, $mapped['segment']['duration_seconds']);
        $this->assertSame('19.80', $mapped['segment']['hourly_price']);
        $this->assertSame([60, 120, 180], $mapped['segment']['waiver_duration_minutes']);
        $this->assertSame('100.00', $mapped['deposit_rule']['deposit_amount']);
        $this->assertSame([1, 2, 3], $mapped['segment']['meta']['legacy_no_deposit_hours']);
    }
}
