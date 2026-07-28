<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\StoreInitialization\Application\Mappers;

use App\Modules\StoreInitialization\Application\Mappers\LegacyGenerateStoreMapper;
use PHPUnit\Framework\TestCase;

class LegacyGenerateStoreMapperTest extends TestCase
{
    public function test_mapper_converts_generate_store_defaults_into_templates_without_fixed_password(): void
    {
        $mapper = new LegacyGenerateStoreMapper();

        $mapped = $mapper->map([
            'taiqiu_list' => [[], []],
            'qipai_list' => [[]],
        ]);

        $this->assertSame(['billiards', 'chess_card'], $mapped['store_template']['store_types']);
        $this->assertSame('password_setup_required', $mapped['store_template']['staff_credential_mode']);
        $this->assertSame('fixed_123456_removed', $mapped['store_template']['meta']['legacy_password_mode']);
        $this->assertSame('A', $mapped['room_templates'][0]['room_prefix']);
        $this->assertSame(2, $mapped['room_templates'][0]['room_count']);
        $this->assertSame('Q', $mapped['room_templates'][1]['room_prefix']);
        $this->assertSame('{room_name}无影灯', $mapped['device_templates'][1]['name_pattern']);
        $this->assertCount(2, $mapped['price_rule_templates'][0]['segments']);
    }
}
