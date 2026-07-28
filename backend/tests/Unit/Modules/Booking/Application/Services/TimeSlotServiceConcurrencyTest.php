<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\TimeSlotService;
use App\Modules\Booking\Domain\Policies\CleaningBufferPolicy;
use App\Shared\Support\Lock\LockService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class TimeSlotServiceConcurrencyTest extends TestCase
{
    public function test_same_room_and_same_time_range_only_one_hold_request_can_succeed(): void
    {
        date_default_timezone_set('Asia/Shanghai');

        $lockStore = new InMemoryLockStore();
        $service = new TimeSlotService(
            lockService: new LockService($lockStore),
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $first = $service->holdSlots([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605001',
        ]);

        $second = $service->holdSlots([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605002',
        ]);

        $this->assertTrue($first['accepted']);
        $this->assertSame('held', $first['status']);
        $this->assertFalse($second['accepted']);
        $this->assertSame('rejected', $second['status']);
        $this->assertSame('tracked_hold_conflict', $second['conflict_reason']);
        $this->assertSame('held', $first['lock_result']['status']);
        $this->assertSame([$first['lock_no']], $second['availability']['blocking_lock_nos']);
    }

    public function test_expired_hold_can_be_cleared_and_same_slot_can_be_held_again(): void
    {
        date_default_timezone_set('Asia/Shanghai');

        $lockStore = new InMemoryLockStore();
        $service = new TimeSlotService(
            lockService: new LockService($lockStore),
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $first = $service->holdSlots([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605003',
            'hold_seconds' => 60,
        ]);

        $expired = $service->expireLocks([
            'now' => '2026-06-05 10:02:00',
        ]);

        $retry = $service->holdSlots([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605004',
        ]);

        $this->assertTrue($first['accepted']);
        $this->assertSame(1, $expired['expired_count']);
        $this->assertTrue($retry['accepted']);
        $this->assertSame('held', $retry['status']);
        $this->assertSame([$first['lock_no']], $expired['expired_lock_nos']);
    }
}
