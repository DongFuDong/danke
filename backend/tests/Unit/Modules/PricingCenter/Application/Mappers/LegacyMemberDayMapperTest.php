<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PricingCenter\Application\Mappers;

use App\Modules\PricingCenter\Application\Mappers\LegacyMemberDayMapper;
use PHPUnit\Framework\TestCase;

class LegacyMemberDayMapperTest extends TestCase
{
    public function test_mapper_outputs_weekday_and_month_day_special_price_rows(): void
    {
        $mapper = new LegacyMemberDayMapper();

        $mapped = $mapper->map([
            'id' => 901,
            'store_id' => 18,
            'week' => 5,
            'day' => '1,15',
            'time' => 90,
            'base_price' => '66.00',
            'over_price' => '30.00',
        ]);

        $this->assertCount(3, $mapped);
        $this->assertSame('weekday', $mapped[0]['rule_type']);
        $this->assertSame('5', $mapped[0]['rule_value']);
        $this->assertSame('month_day', $mapped[1]['rule_type']);
        $this->assertSame('1', $mapped[1]['rule_value']);
        $this->assertSame('15', $mapped[2]['rule_value']);
        $this->assertSame(90, $mapped[0]['override_base_duration_minutes']);
        $this->assertSame('66.00', $mapped[0]['override_base_price']);
        $this->assertSame(901, $mapped[0]['legacy_member_day_id']);
    }
}
