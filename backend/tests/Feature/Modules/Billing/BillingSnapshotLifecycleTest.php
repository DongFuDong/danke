<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Billing;

use App\Modules\Billing\Infrastructure\Models\BillingRuleModel;
use App\Modules\Billing\Infrastructure\Models\PriceTimeRangeModel;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderApplicationService as OrderCenterWriteService;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BillingSnapshotLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(LockStoreInterface::class, ArrayLockStore::class);

        Schema::disableForeignKeyConstraints();
        foreach ([
            'order_operation_logs',
            'order_items',
            'order_events',
            'order_state_logs',
            'order_amount_snapshots',
            'orders',
            'billing_details',
            'billing_anomaly_records',
            'billing_replay_runs',
            'billing_snapshots',
            'price_time_ranges',
            'billing_rules',
            'booking_slots',
            'booking_rules',
            'booking_locks',
            'migrations',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Artisan::call('migrate:install');
        foreach (['booking', 'order', 'billing'] as $path) {
            Artisan::call('migrate', [
                '--path' => 'database/migrations/' . $path,
                '--realpath' => false,
                '--force' => true,
            ]);
        }

        $this->seedMinuteRule();
    }

    public function test_create_booking_order_persists_preview_billing_snapshot_and_details(): void
    {
        $lock = $this->createLock([
            'idempotency_key' => 'billing-lock-preview-001',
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
            'idempotency_key' => 'billing-order-create-001',
            'time_range' => [
                'start_at' => '2030-06-08 10:00:00',
                'end_at' => '2030-06-08 12:00:00',
            ],
            'price_snapshot' => [
                'room_name' => 'VIP Room A01',
                'store_name' => 'Store 9',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.billing_snapshot.snapshot_type', 'preview')
            ->assertJsonPath('data.billing_snapshot.order_no', $response->json('data.order.orderNo'))
            ->assertJsonPath('data.order_amount_snapshot.billing_snapshot_id', $response->json('data.billing_snapshot.billing_snapshot_id'))
            ->assertJsonPath('data.order_amount_snapshot.summary_amount', '66.00');

        $orderNo = (string) $response->json('data.order.orderNo');
        $snapshotId = (string) $response->json('data.billing_snapshot.billing_snapshot_id');

        $this->assertDatabaseHas('billing_snapshots', [
            'billing_snapshot_no' => $snapshotId,
            'snapshot_type' => 'preview',
            'order_no' => $orderNo,
        ]);
        $this->assertDatabaseHas('billing_details', [
            'billing_snapshot_id' => $snapshotId,
            'code' => 'time_slice',
        ]);
        $this->assertDatabaseHas('order_amount_snapshots', [
            'order_no' => $orderNo,
            'snapshot_type' => 'main_order',
            'source_module' => 'billing',
        ]);

        $detail = $this->getJson('/api/user/orders/' . $orderNo);
        $detail
            ->assertOk()
            ->assertJsonPath('data.detail.billing_snapshot.placeholder', false)
            ->assertJsonPath('data.detail.billing_snapshot.created.billing_snapshot_id', $snapshotId);
    }

    public function test_complete_order_persists_settlement_snapshot_without_overwriting_preview_truth(): void
    {
        $orderNo = $this->createCompletableOrder('billing-order-complete-001');

        /** @var OrderApplicationService $service */
        $service = app(OrderApplicationService::class);
        $result = $service->completeOrder($orderNo, [
            'operator_type' => 'merchant',
            'operator_id' => 9001,
        ]);

        $previewSnapshotId = (string) data_get($result['order']->meta, 'price_snapshot.billing_snapshot_id');
        $settlementSnapshotId = (string) $result['billing_snapshot']['billing_snapshot_id'];

        $this->assertSame('settlement', $result['billing_snapshot']['snapshot_type']);
        $this->assertNotSame($previewSnapshotId, $settlementSnapshotId);
        $this->assertDatabaseHas('billing_snapshots', [
            'billing_snapshot_no' => $settlementSnapshotId,
            'snapshot_type' => 'settlement',
            'order_no' => $orderNo,
        ]);
        $this->assertDatabaseHas('billing_details', [
            'billing_snapshot_id' => $settlementSnapshotId,
        ]);
        $this->assertDatabaseHas('order_amount_snapshots', [
            'order_no' => $orderNo,
            'snapshot_type' => 'main_order',
            'source_billing_snapshot_id' => $result['billing_snapshot']['billing_snapshot_db_id'],
        ]);

        $detail = $this->getJson('/api/admin/orders/' . $orderNo);
        $detail
            ->assertOk()
            ->assertJsonPath('data.detail.billing_snapshot.created.billing_snapshot_id', $previewSnapshotId)
            ->assertJsonPath('data.detail.billing_snapshot.created.snapshot_type', 'preview')
            ->assertJsonPath('data.detail.billing_snapshot.settlement.billing_snapshot_id', $settlementSnapshotId)
            ->assertJsonPath('data.detail.billing_snapshot.settlement.snapshot_type', 'settlement');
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
            'idempotency_key' => 'billing-lock-default-001',
            'business_hours' => [
                ['start' => '09:00', 'end' => '23:00'],
            ],
        ], $overrides));
    }

    private function createCompletableOrder(string $idempotencyKey): string
    {
        $lock = $this->createLock([
            'idempotency_key' => 'lock-' . $idempotencyKey,
            'start_at' => '2030-06-09 10:00:00',
            'end_at' => '2030-06-09 12:00:00',
            'hold_base_at' => '2030-06-09 09:55:00',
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
                'room_name' => 'VIP Room A01',
                'store_name' => 'Store 9',
            ],
        ]);

        $order->assertCreated();
        $orderNo = (string) $order->json('data.order.orderNo');

        /** @var OrderCenterWriteService $writeService */
        $writeService = app(OrderCenterWriteService::class);
        $writeService->markPaid($orderNo, ['payment_order_no' => 'PAY-' . $idempotencyKey]);
        $writeService->startOrder($orderNo, ['device_command_no' => 'CMD-' . $idempotencyKey]);
        $writeService->confirmFinish($orderNo, ['finish_reason' => 'session_end']);

        return $orderNo;
    }

    private function seedMinuteRule(): void
    {
        $rule = BillingRuleModel::query()->create([
            'rule_no' => 'RULE-BILLING-FEATURE-001',
            'scope_type' => 'store',
            'store_id' => 9,
            'business_type' => 'general',
            'billing_strategy' => 'minute',
            'version' => 1,
            'enabled_flag' => true,
            'priority' => 100,
        ]);

        PriceTimeRangeModel::query()->create([
            'billing_rule_id' => $rule->id,
            'weekday' => null,
            'start_time' => '00:00:00',
            'end_time' => '00:00:00',
            'price_type' => 'minute',
            'hourly_price' => '33.00',
            'price_per_second_cent' => '0.9167',
            'minimum_charge_amount' => '0.00',
            'minimum_charge_duration_seconds' => 0,
            'duration_seconds' => 0,
            'sort_order' => 1,
            'enabled_flag' => true,
        ]);
    }
}
