<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Order;

use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderCreateBookingApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(LockStoreInterface::class, ArrayLockStore::class);

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('order_operation_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_state_logs');
        Schema::dropIfExists('order_amount_snapshots');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('payment_callback_logs');
        Schema::dropIfExists('refund_transactions');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('store_business_hours');
        Schema::dropIfExists('store_images');
        Schema::dropIfExists('store_third_party_bindings');
        Schema::dropIfExists('store_feature_flags');
        Schema::dropIfExists('store_profiles');
        Schema::dropIfExists('store_status_logs');
        Schema::dropIfExists('store_subscriptions');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('franchisee_status_logs');
        Schema::dropIfExists('franchisee_contracts');
        Schema::dropIfExists('franchisees');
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
        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/franchisee',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/store',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/payment',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_user_can_create_booking_order_with_order_item_event_and_state_log(): void
    {
        $lock = $this->createLock([
            'idempotency_key' => 'lock-success-001',
            'start_at' => '2030-06-08 10:00:00',
            'end_at' => '2030-06-08 12:00:00',
            'hold_base_at' => '2030-06-08 09:55:00',
        ]);

        $response = $this->postJson('/api/user/orders', [
            'room_id' => 301,
            'store_id' => 9,
            'member_id' => 1001,
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => $lock->json('data.lock_token'),
            'idempotency_key' => 'order-create-001',
            'time_range' => [
                'start_at' => '2030-06-08 10:00:00',
                'end_at' => '2030-06-08 12:00:00',
            ],
            'price_snapshot' => [
                'original_amount' => '88.00',
                'final_amount' => '66.00',
                'room_name' => 'VIP Room A01',
                'store_name' => 'Store 9',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.order.status', 'PENDING_PAYMENT')
            ->assertJsonPath('data.order.bookingLockNo', $lock->json('data.lock_no'))
            ->assertJsonPath('data.order_items.0.resourceName', 'VIP Room A01')
            ->assertJsonPath('data.order_event.eventName', 'order.created')
            ->assertJsonPath('data.order_state_log.toState', 'PENDING_PAYMENT')
            ->assertJsonPath('data.order_operation_log.operationType', 'create_booking_order');

        $orderNo = $response->json('data.order.orderNo');

        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'booking_lock_no' => $lock->json('data.lock_no'),
            'status' => 'PENDING_PAYMENT',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_no' => $orderNo,
            'room_id' => 301,
            'item_type' => 'booking_room_slot',
        ]);
        $this->assertDatabaseHas('order_events', [
            'order_no' => $orderNo,
            'event_name' => 'order.created',
        ]);
        $this->assertDatabaseHas('order_state_logs', [
            'order_no' => $orderNo,
            'action' => 'create_booking_order',
            'to_state' => 'PENDING_PAYMENT',
        ]);
        $this->assertDatabaseHas('order_operation_logs', [
            'order_no' => $orderNo,
            'operation_type' => 'create_booking_order',
        ]);

        $detail = $this->getJson('/api/user/orders/' . $orderNo);
        $detail
            ->assertOk()
            ->assertJsonPath('data.detail.status', 'PENDING_PAYMENT')
            ->assertJsonPath('data.detail.items.0.start_at', '2030-06-08 10:00:00')
            ->assertJsonPath('data.detail.event_records.0.event_name', 'order.created')
            ->assertJsonPath('data.detail.status_timeline.0.status', 'PENDING_PAYMENT');

        $events = $this->getJson('/api/user/orders/' . $orderNo . '/event-records');
        $events
            ->assertOk()
            ->assertJsonPath('data.items.0.event_name', 'order.created');
    }

    public function test_order_creation_rejects_invalid_lock_token(): void
    {
        $response = $this->postJson('/api/user/orders', [
            'room_id' => 301,
            'lock_token' => 'invalid-token',
            'time_range' => [
                'start_at' => '2026-06-08 10:00:00',
                'end_at' => '2026-06-08 12:00:00',
            ],
            'price_snapshot' => [
                'final_amount' => '66.00',
            ],
        ]);

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 140911)
            ->assertJsonPath('data.reason', 'lock_invalid');
    }

    public function test_order_creation_rejects_expired_lock(): void
    {
        $lock = $this->createLock([
            'idempotency_key' => 'lock-expired-001',
            'hold_seconds' => 60,
            'hold_base_at' => '2030-06-08 10:00:00',
            'start_at' => '2030-06-08 10:00:00',
            'end_at' => '2030-06-08 12:00:00',
        ]);

        $this->artisan('booking:expire-locks', [
            '--now' => '2030-06-08 10:02:00',
            '--json' => true,
        ])->assertExitCode(0);

        $response = $this->postJson('/api/user/orders', [
            'room_id' => 301,
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => $lock->json('data.lock_token'),
            'time_range' => [
                'start_at' => '2030-06-08 10:00:00',
                'end_at' => '2030-06-08 12:00:00',
            ],
            'price_snapshot' => [
                'final_amount' => '66.00',
            ],
        ]);

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 140912)
            ->assertJsonPath('data.reason', 'lock_expired');
    }

    public function test_duplicate_submission_replays_existing_order_for_same_lock(): void
    {
        $lock = $this->createLock([
            'idempotency_key' => 'lock-duplicate-001',
            'start_at' => '2030-06-08 13:00:00',
            'end_at' => '2030-06-08 14:00:00',
            'hold_base_at' => '2030-06-08 12:55:00',
        ]);

        $payload = [
            'room_id' => 301,
            'store_id' => 9,
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => $lock->json('data.lock_token'),
            'time_range' => [
                'start_at' => '2030-06-08 13:00:00',
                'end_at' => '2030-06-08 14:00:00',
            ],
            'price_snapshot' => [
                'original_amount' => '50.00',
                'final_amount' => '50.00',
            ],
        ];

        $first = $this->postJson('/api/user/orders', $payload);
        $second = $this->postJson('/api/user/orders', $payload);

        $first->assertCreated();
        $second
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 'replayed')
            ->assertJsonPath('data.replayed', true)
            ->assertJsonPath('data.order.orderNo', $first->json('data.order.orderNo'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
    }

    private function createLock(array $overrides = [])
    {
        return $this->postJson('/api/user/bookings/lock', array_merge([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2030-06-08 10:00:00',
            'end_at' => '2030-06-08 12:00:00',
            'hold_seconds' => 600,
            'hold_base_at' => '2030-06-08 09:55:00',
            'idempotency_key' => 'lock-default-001',
            'business_hours' => [
                ['start' => '09:00', 'end' => '23:00'],
            ],
        ], $overrides));
    }
}
