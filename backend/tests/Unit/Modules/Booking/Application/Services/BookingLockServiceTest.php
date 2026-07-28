<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\BookingLockService;
use App\Modules\Booking\Infrastructure\Repositories\InMemoryBookingLockRepository;
use App\Shared\Support\Lock\LockService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class BookingLockServiceTest extends TestCase
{
    public function test_first_lock_succeeds_and_second_overlapping_lock_fails(): void
    {
        $service = $this->makeService();

        $first = $service->lock([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605001',
            'idempotency_key' => 'lock-001',
        ]);

        $second = $service->lock([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:30:00',
            'end_at' => '2026-06-05 11:30:00',
            'reservation_no' => 'PB20260605002',
            'idempotency_key' => 'lock-002',
        ]);

        $this->assertTrue($first['accepted']);
        $this->assertSame('held', $first['status']);
        $this->assertFalse($second['accepted']);
        $this->assertSame('existing_active_lock', $second['conflict_reason']);
        $this->assertSame($first['lock_no'], $second['blocking_lock_no']);
    }

    public function test_same_idempotency_key_replays_existing_lock_result(): void
    {
        $service = $this->makeService();

        $first = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605003',
            'idempotency_key' => 'lock-replay-001',
        ]);

        $retry = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605003',
            'idempotency_key' => 'lock-replay-001',
        ]);

        $this->assertTrue($first['accepted']);
        $this->assertSame('replayed', $retry['status']);
        $this->assertTrue($retry['accepted']);
        $this->assertSame($first['lock_no'], $retry['lock_no']);
    }

    public function test_release_frees_slot_for_new_lock(): void
    {
        $service = $this->makeService();

        $first = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605004',
            'idempotency_key' => 'lock-release-001',
        ]);

        $released = $service->release([
            'lock_no' => $first['lock_no'],
            'lock_token' => $first['lock_token'],
            'released_at' => '2026-06-05 10:10:00',
        ]);

        $retry = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605005',
            'idempotency_key' => 'lock-release-002',
        ]);

        $this->assertTrue($released['released']);
        $this->assertSame('released', $released['status']);
        $this->assertTrue($retry['accepted']);
        $this->assertSame('held', $retry['status']);
    }

    public function test_expire_marks_stale_hold_and_unlocks_slot(): void
    {
        $service = $this->makeService();

        $first = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605006',
            'idempotency_key' => 'lock-expire-001',
            'hold_seconds' => 60,
            'hold_base_at' => '2026-06-05 10:00:00',
        ]);

        $expired = $service->expire([
            'now' => '2026-06-05 10:02:00',
        ]);

        $retry = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605007',
            'idempotency_key' => 'lock-expire-002',
            'now' => '2026-06-05 10:02:00',
        ]);

        $this->assertTrue($first['accepted']);
        $this->assertSame(1, $expired['expired_count']);
        $this->assertSame([$first['lock_no']], $expired['expired_lock_nos']);
        $this->assertTrue($retry['accepted']);
    }

    public function test_promote_turns_hold_into_formal_occupancy_and_still_blocks_overlap(): void
    {
        $service = $this->makeService();

        $held = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605008',
            'idempotency_key' => 'lock-promote-001',
        ]);

        $promoted = $service->promote([
            'lock_no' => $held['lock_no'],
            'order_no' => 'BO20260605001',
            'promoted_at' => '2026-06-05 10:05:00',
        ]);

        $overlap = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:15:00',
            'end_at' => '2026-06-05 10:45:00',
            'reservation_no' => 'PB20260605009',
            'idempotency_key' => 'lock-promote-002',
        ]);

        $this->assertTrue($promoted['promoted']);
        $this->assertSame('promoted', $promoted['status']);
        $this->assertSame('BO20260605001', $promoted['order_no']);
        $this->assertFalse($overlap['accepted']);
        $this->assertSame('existing_active_lock', $overlap['conflict_reason']);
    }

    public function test_release_is_idempotent_for_missing_and_already_released_locks(): void
    {
        $service = $this->makeService();

        $missing = $service->release([
            'lock_no' => 'BL-MISSING',
        ]);

        $held = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605010',
            'idempotency_key' => 'lock-release-idempotent-001',
        ]);

        $released = $service->release([
            'lock_no' => $held['lock_no'],
            'lock_token' => $held['lock_token'],
        ]);

        $repeat = $service->release([
            'lock_no' => $held['lock_no'],
            'lock_token' => $held['lock_token'],
        ]);

        $this->assertSame('not_found', $missing['status']);
        $this->assertTrue($released['released']);
        $this->assertFalse($repeat['released']);
        $this->assertSame('released', $repeat['status']);
    }

    public function test_room_timeline_mutex_rejects_second_request_while_first_is_still_inside_critical_section(): void
    {
        $repository = new InMemoryBookingLockRepository();
        $lockStore = new InMemoryLockStore();
        $service = new BookingLockService(
            $repository,
            new LockService($lockStore),
        );

        $result = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605011',
            'idempotency_key' => 'lock-concurrency-001',
            'meta' => [
                'test' => 'first-call',
            ],
        ]);

        $this->assertTrue($result['accepted']);

        $manualRoomLock = (new LockService($lockStore))->acquire('booking:room:301:timeline', 30, 'manual-holder');
        $this->assertNotNull($manualRoomLock);

        $blocked = $service->lock([
            'room_id' => 301,
            'start_at' => '2026-06-05 11:00:00',
            'end_at' => '2026-06-05 12:00:00',
            'reservation_no' => 'PB20260605012',
            'idempotency_key' => 'lock-concurrency-002',
        ]);

        $this->assertFalse($blocked['accepted']);
        $this->assertSame('concurrent_lock_unavailable', $blocked['conflict_reason']);
    }

    private function makeService(): BookingLockService
    {
        return new BookingLockService(
            new InMemoryBookingLockRepository(),
            new LockService(new InMemoryLockStore()),
        );
    }
}
