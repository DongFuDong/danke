<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Mappers;

use App\Modules\Booking\Application\Mappers\LegacyPrebookMapper;
use App\Modules\Booking\Domain\Enums\BookingStatus;
use PHPUnit\Framework\TestCase;

class LegacyPrebookMapperTest extends TestCase
{
    public function test_map_prebook_preserves_legacy_to_new_field_intent(): void
    {
        date_default_timezone_set('Asia/Shanghai');

        $mapper = new LegacyPrebookMapper();

        $mapped = $mapper->mapPrebook([
            'id' => 1001,
            'out_trade_no' => 'PB20260604001',
            'member_id' => 88,
            'store_id' => 9,
            'carport_id' => 301,
            'origin_carport_id' => 300,
            'status' => 2,
            'order_type' => 1,
            'pay_type' => 2,
            'start_time' => 1780531200,
            'end_time' => 1780538400,
            'orig_end_time' => 1780536600,
            'pay_time' => 1780531000,
            'transfer_time' => 1780534800,
            'price_content' => '{"base":"99.00"}',
            'in_wash_price' => '{"rule":"night"}',
            'balance_amount' => '20.00',
            'online_amount' => '79.00',
            'card_price' => '0.00',
            'card_free_time' => 0,
            'card_free_price' => '0.00',
            'order_id' => 5001,
            'is_now_start' => 1,
            'is_reschedule' => 0,
            'has_renew' => 1,
            'total_game_time' => 120,
            'member_card_id' => 7001,
        ]);

        $this->assertSame('hy_prebook', $mapped['legacy_source_table']);
        $this->assertSame(1001, $mapped['legacy_source_id']);
        $this->assertSame('PB20260604001', $mapped['reservation_no']);
        $this->assertSame(301, $mapped['room_id']);
        $this->assertSame(300, $mapped['origin_room_id']);
        $this->assertSame(BookingStatus::WAIT_USE->value, $mapped['status']);
        $this->assertSame('{"base":"99.00"}', $mapped['price_snapshot']);
        $this->assertSame('{"rule":"night"}', $mapped['active_price_rule_snapshot']);
        $this->assertSame('2026-06-04T08:00:00+08:00', $mapped['start_at']);
        $this->assertSame('2026-06-04T10:00:00+08:00', $mapped['end_at']);
        $this->assertSame(5001, $mapped['meta']['legacy_order_id']);
        $this->assertSame(7001, $mapped['meta']['member_card_id']);
        $this->assertTrue($mapped['meta']['is_now_start']);
        $this->assertTrue($mapped['meta']['has_renew']);
    }

    public function test_map_prebook_sub_converts_plan_minutes_into_duration_seconds(): void
    {
        date_default_timezone_set('Asia/Shanghai');

        $mapper = new LegacyPrebookMapper();

        $mapped = $mapper->mapPrebookSub([
            'id' => 2002,
            'prebook_id' => 1001,
            'out_trade_no' => 'PB20260604001',
            'carport_id' => 301,
            'store_price_id' => 19,
            'status' => 3,
            'start_time' => 1780560000,
            'end_time' => 1780563600,
            'plan_time' => 60,
            'plan_price' => '50.00',
            'card_price' => '0.00',
            'balance_amount' => '10.00',
            'online_amount' => '40.00',
            'price_content' => '{"sub":"yes"}',
            'in_wash_price' => '{"rule":"mid"}',
            'member_card_id' => 7001,
        ]);

        $this->assertSame('hy_prebook_sub', $mapped['legacy_source_table']);
        $this->assertSame(1001, $mapped['legacy_parent_id']);
        $this->assertSame(19, $mapped['package_plan_id']);
        $this->assertSame(3600, $mapped['duration_seconds']);
        $this->assertSame(BookingStatus::IN_USE->value, $mapped['status']);
        $this->assertSame('50.00', $mapped['amount_snapshot']['plan_price']);
        $this->assertSame('{"sub":"yes"}', $mapped['meta']['price_content']);
    }

    public function test_unknown_legacy_status_falls_back_to_exception(): void
    {
        $mapper = new LegacyPrebookMapper();

        $mapped = $mapper->mapPrebook([
            'id' => 1,
            'status' => 99,
        ]);

        $this->assertSame(BookingStatus::EXCEPTION->value, $mapped['status']);
        $this->assertArrayHasKey('hy_prebook.status', $mapper->legacyFieldMap());
    }
}
