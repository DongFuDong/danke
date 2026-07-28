<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Booking;

use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingLockApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(LockStoreInterface::class, ArrayLockStore::class);

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('booking_rules');
        Schema::dropIfExists('booking_locks');
        Schema::dropIfExists('migrations');
        Schema::enableForeignKeyConstraints();
        Artisan::call('migrate:install');
        Artisan::call('migrate', [
            '--path' => 'database/migrations/booking',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_user_can_query_available_slots_and_see_held_slot_become_unavailable(): void
    {
        $initial = $this->getJson('/api/user/rooms/301/available-slots?start_at=2026-06-05 10:00:00&slot_count=2&interval_minutes=30&slot_duration_minutes=30&business_hours[0][start]=10:00&business_hours[0][end]=12:00');

        $initial
            ->assertOk()
            ->assertJsonPath('data.available_slots.0.is_available', true);

        $lock = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 10:30:00',
            'hold_seconds' => 300,
            'hold_base_at' => '2026-06-05 10:00:00',
            'idempotency_key' => 'feature-lock-slot-001',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $lock->assertCreated();

        $afterHold = $this->getJson('/api/user/rooms/301/available-slots?start_at=2026-06-05 10:00:00&slot_count=2&interval_minutes=30&slot_duration_minutes=30&business_hours[0][start]=10:00&business_hours[0][end]=12:00&now=2026-06-05 10:00:00');

        $afterHold
            ->assertOk()
            ->assertJsonPath('data.available_slots.0.is_available', false)
            ->assertJsonPath('data.available_slots.0.unavailable_reason', 'tracked_hold_conflict')
            ->assertJsonPath('data.available_slots.0.blocking_lock_nos.0', $lock->json('data.lock_no'));
    }

    public function test_user_lock_returns_lock_token_and_duplicate_lock_conflicts(): void
    {
        $first = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'hold_seconds' => 300,
            'hold_base_at' => '2026-06-05 10:00:00',
            'idempotency_key' => 'feature-lock-001',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $first
            ->assertCreated()
            ->assertJsonPath('data.lock_no', fn ($value) => is_string($value) && str_starts_with($value, 'BL-'))
            ->assertJsonPath('data.lock_token', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.locked_slot.room_id', 301)
            ->assertJsonPath('data.usage.release_requires', 'lock_no + lock_token for user-initiated release');

        $duplicate = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:20:00',
            'end_at' => '2026-06-05 11:30:00',
            'hold_seconds' => 300,
            'hold_base_at' => '2026-06-05 10:00:00',
            'idempotency_key' => 'feature-lock-002',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $duplicate
            ->assertStatus(409)
            ->assertJsonPath('code', 140901)
            ->assertJsonPath('data.conflict_reason', 'tracked_hold_conflict')
            ->assertJsonPath('data.blocking_lock_no', $first->json('data.lock_no'));
    }

    public function test_release_requires_matching_lock_token_for_user_but_order_cancel_can_release_by_reservation_no(): void
    {
        $lock = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'reservation_no' => 'PB20260605021',
            'hold_seconds' => 300,
            'hold_base_at' => '2026-06-05 10:00:00',
            'idempotency_key' => 'feature-release-001',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $wrongToken = $this->postJson('/api/user/bookings/release', [
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => 'wrong-token',
        ]);

        $wrongToken
            ->assertStatus(409)
            ->assertJsonPath('code', 140902)
            ->assertJsonPath('data.conflict_reason', 'lock_token_mismatch');

        $released = $this->postJson('/api/user/bookings/release', [
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => $lock->json('data.lock_token'),
        ]);

        $released
            ->assertOk()
            ->assertJsonPath('data.released', true)
            ->assertJsonPath('data.lock_no', $lock->json('data.lock_no'));

        $lockForCancel = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 12:00:00',
            'end_at' => '2026-06-05 13:00:00',
            'reservation_no' => 'PB20260605022',
            'hold_seconds' => 300,
            'hold_base_at' => '2026-06-05 12:00:00',
            'idempotency_key' => 'feature-release-002',
            'business_hours' => [
                ['start' => '10:00', 'end' => '14:00'],
            ],
        ]);

        $cancelRelease = $this->postJson('/api/user/bookings/release', [
            'reservation_no' => 'PB20260605022',
            'release_reason' => 'order_cancel',
        ]);

        $cancelRelease
            ->assertOk()
            ->assertJsonPath('data.released', true)
            ->assertJsonPath('data.lock_no', $lockForCancel->json('data.lock_no'))
            ->assertJsonPath('data.release_reason', 'order_cancel');
    }

    public function test_expire_command_clears_stale_lock_and_slot_can_be_locked_again(): void
    {
        $lock = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'hold_seconds' => 60,
            'hold_base_at' => '2026-06-05 10:00:00',
            'idempotency_key' => 'feature-expire-001',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $this->artisan('booking:expire-locks', [
            '--now' => '2026-06-05 10:02:00',
            '--json' => true,
        ])->expectsOutputToContain($lock->json('data.lock_no'))
            ->assertExitCode(0);

        $retry = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:00:00',
            'end_at' => '2026-06-05 11:00:00',
            'hold_seconds' => 300,
            'hold_base_at' => '2026-06-05 10:02:00',
            'now' => '2026-06-05 10:02:00',
            'idempotency_key' => 'feature-expire-002',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $retry
            ->assertCreated()
            ->assertJsonPath('data.accepted', true);
    }
}
