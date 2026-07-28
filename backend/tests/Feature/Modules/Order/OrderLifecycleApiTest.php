<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Order;

use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderApplicationService as OrderCenterWriteService;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderLifecycleApiTest extends TestCase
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

    public function test_user_and_admin_can_query_created_order_detail(): void
    {
        $orderNo = $this->createPendingOrder();

        $userDetail = $this->getJson('/api/user/orders/' . $orderNo);
        $userDetail
            ->assertOk()
            ->assertJsonPath('data.detail.basic_info.order_no', $orderNo)
            ->assertJsonPath('data.detail.basic_info.status', 'PENDING_PAYMENT')
            ->assertJsonPath('data.detail.items.0.resource_name', 'VIP Room A01')
            ->assertJsonPath('data.detail.state_timeline.0.to_state', 'PENDING_PAYMENT')
            ->assertJsonPath('data.detail.event_records.0.event_name', 'order.created')
            ->assertJsonPath('data.detail.billing_snapshot.placeholder', true)
            ->assertJsonPath('data.detail.payment_info.placeholder', true);

        $adminList = $this->getJson('/api/admin/orders');
        $adminList
            ->assertOk()
            ->assertJsonPath('data.items.0.order_no', $orderNo);

        $adminDetail = $this->getJson('/api/admin/orders/' . $orderNo);
        $adminDetail
            ->assertOk()
            ->assertJsonPath('data.detail.basic_info.order_no', $orderNo)
            ->assertJsonPath('data.detail.event_records.0.event_name', 'order.created');
    }

    public function test_pending_payment_order_can_be_cancelled_and_logs_are_traceable(): void
    {
        $orderNo = $this->createPendingOrder('order-cancel-001');

        $response = $this->postJson('/api/user/orders/' . $orderNo . '/cancel', [
            'reason' => 'user changed mind',
            'operator_id' => 1001,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.order.status', 'CANCELLED')
            ->assertJsonPath('data.order_event.eventName', 'order.cancelled')
            ->assertJsonPath('data.order_operation_log.operationType', 'cancel_order');

        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'CANCELLED',
        ]);
        $this->assertDatabaseHas('order_events', [
            'order_no' => $orderNo,
            'event_name' => 'order.cancelled',
        ]);
        $this->assertDatabaseHas('order_operation_logs', [
            'order_no' => $orderNo,
            'operation_type' => 'cancel_order',
        ]);
    }

    public function test_completed_order_cannot_be_cancelled(): void
    {
        $orderNo = $this->createCompletableOrder('order-illegal-cancel-001');

        /** @var OrderApplicationService $service */
        $service = app(OrderApplicationService::class);
        $service->completeOrder($orderNo, [
            'operator_type' => 'system',
        ]);

        $response = $this->postJson('/api/user/orders/' . $orderNo . '/cancel');

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 140921)
            ->assertJsonPath('data.reason', 'illegal_cancel');
    }

    public function test_complete_order_action_changes_status_and_writes_operation_log(): void
    {
        $orderNo = $this->createCompletableOrder('order-complete-001');

        /** @var OrderApplicationService $service */
        $service = app(OrderApplicationService::class);
        $result = $service->completeOrder($orderNo, [
            'operator_type' => 'merchant',
            'operator_id' => 9001,
            'reason' => 'room closed',
        ]);

        $this->assertSame('COMPLETED', $result['order']->status);
        $this->assertSame('complete_order', $result['order_operation_log']->operationType);

        $detail = $this->getJson('/api/admin/orders/' . $orderNo);
        $detail
            ->assertOk()
            ->assertJsonPath('data.detail.basic_info.status', 'COMPLETED')
            ->assertJsonPath('data.detail.operation_logs.0.operation_type', 'create_booking_order')
            ->assertJsonPath('data.detail.operation_logs.1.operation_type', 'complete_order');

        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'COMPLETED',
        ]);
        $this->assertDatabaseHas('order_operation_logs', [
            'order_no' => $orderNo,
            'operation_type' => 'complete_order',
        ]);
        $this->assertDatabaseHas('order_events', [
            'order_no' => $orderNo,
            'event_name' => 'order.completed',
        ]);
    }

    private function createPendingOrder(string $idempotencyKey = 'order-query-001'): string
    {
        $lock = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2030-06-09 10:00:00',
            'end_at' => '2030-06-09 12:00:00',
            'hold_seconds' => 600,
            'hold_base_at' => '2030-06-09 09:55:00',
            'idempotency_key' => 'lock-' . $idempotencyKey,
            'business_hours' => [
                ['start' => '09:00', 'end' => '23:00'],
            ],
        ]);

        $order = $this->postJson('/api/user/orders', [
            'room_id' => 301,
            'store_id' => 9,
            'member_id' => 1001,
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => $lock->json('data.lock_token'),
            'idempotency_key' => $idempotencyKey,
            'time_range' => [
                'start_at' => '2030-06-09 10:00:00',
                'end_at' => '2030-06-09 12:00:00',
            ],
            'price_snapshot' => [
                'original_amount' => '88.00',
                'final_amount' => '66.00',
                'room_name' => 'VIP Room A01',
                'store_name' => 'Store 9',
            ],
        ]);

        $order->assertCreated();

        return (string) $order->json('data.order.orderNo');
    }

    private function createCompletableOrder(string $idempotencyKey): string
    {
        $orderNo = $this->createPendingOrder($idempotencyKey);

        /** @var OrderCenterWriteService $service */
        $service = app(OrderCenterWriteService::class);
        $service->markPaid($orderNo, ['payment_order_no' => 'PAY-' . $idempotencyKey]);
        $service->startOrder($orderNo, ['device_command_no' => 'CMD-' . $idempotencyKey]);
        $service->confirmFinish($orderNo, ['finish_reason' => 'session_end']);

        return $orderNo;
    }
}
