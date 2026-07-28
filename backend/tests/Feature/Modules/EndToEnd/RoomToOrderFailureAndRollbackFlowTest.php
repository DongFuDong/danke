<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\EndToEnd;

use App\Modules\Billing\Infrastructure\Models\BillingRuleModel;
use App\Modules\Billing\Infrastructure\Models\PriceTimeRangeModel;
use App\Modules\Device\Application\Tasks\DeviceCommandTimeoutScanTask;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\Payment\Application\Services\WechatCallbackSignatureService;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoomToOrderFailureAndRollbackFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(LockStoreInterface::class, ArrayLockStore::class);

        $fakeMqttClient = new FakeMqttClient();
        $mqttGateway = new MqttDeviceGateway($fakeMqttClient);
        $this->app->instance(FakeMqttClient::class, $fakeMqttClient);
        $this->app->instance(MqttDeviceGateway::class, $mqttGateway);
        $this->app->instance(DeviceGatewayInterface::class, $mqttGateway);

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/device',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_06_02_000100_create_idempotency_records_table.php',
            '--realpath' => false,
            '--force' => true,
        ]);
        foreach (['store', 'room', 'booking', 'order', 'payment', 'device', 'billing'] as $path) {
            Artisan::call('migrate', [
                '--path' => 'database/migrations/' . $path,
                '--realpath' => false,
                '--force' => true,
            ]);
        }

        $this->seedStoreRoomAndBilling();
    }

    public function test_payment_failure_does_not_push_order_into_wait_use_or_device_flow(): void
    {
        $roomId = $this->createRoom('FAIL-PAY-A01');
        $order = $this->createBookingOrder($roomId, 'failure-pay');
        $payment = $this->createPayment($order['order_no'], 'failure-pay');

        $response = $this->postJson('/api/callback/wechat/pay', $this->signWechatPayload([
            'payment_transaction_no' => $payment['payment_transaction_no'],
            'payment_order_no' => $payment['payment_order_no'],
            'out_trade_no' => $payment['out_trade_no'],
            'transaction_id' => 'wx-failure-pay-001',
            'amount' => '65.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ]));

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 150431)
            ->assertJsonPath('data.reason', 'amount_mismatch');

        $this->assertDatabaseHas('orders', [
            'order_no' => $order['order_no'],
            'status' => 'PENDING_PAYMENT',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'payment_transaction_no' => $payment['payment_transaction_no'],
            'status' => 'PENDING',
        ]);
        $this->assertSame(
            'IDLE',
            (string) (DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state') ?? 'IDLE')
        );
        $this->assertSame(0, DB::table('device_commands')->where('order_no', $order['order_no'])->count());
    }

    public function test_paid_order_cancel_releases_booking_lock_and_room_hold(): void
    {
        $roomId = $this->createRoom('CANCEL-A01');
        $order = $this->createBookingOrder($roomId, 'cancel-paid');
        $this->markOrderPaid($order['order_no'], 'cancel-paid');

        $this->assertSame(
            'WAIT_USE',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );

        $cancel = $this->postJson('/api/user/orders/' . $order['order_no'] . '/cancel', [
            'reason' => 'user_cancel_after_pay',
            'operator_id' => 1001,
        ]);

        $cancel
            ->assertOk()
            ->assertJsonPath('data.order.status', 'CANCELLED')
            ->assertJsonPath('data.booking_lock_release.released', true)
            ->assertJsonPath('data.room_state_release.status', 'released');

        $this->assertDatabaseHas('booking_locks', [
            'lock_no' => $order['lock_no'],
            'status' => 'released',
        ]);
        $this->assertSame(
            'IDLE',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );

        $retryLock = $this->createLock($roomId, 'cancel-relock');
        $this->assertNotSame('', $retryLock['lock_no']);
    }

    public function test_duplicate_payment_callback_keeps_closed_loop_side_effects_idempotent(): void
    {
        $roomId = $this->createRoom('PAY-REPLAY-A01');
        $order = $this->createBookingOrder($roomId, 'pay-replay');
        $payment = $this->createPayment($order['order_no'], 'pay-replay');
        $payload = $this->signWechatPayload([
            'payment_transaction_no' => $payment['payment_transaction_no'],
            'payment_order_no' => $payment['payment_order_no'],
            'out_trade_no' => $payment['out_trade_no'],
            'transaction_id' => 'wx-pay-replay-001',
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ]);

        $this->postJson('/api/callback/wechat/pay', $payload)
            ->assertOk()
            ->assertJsonPath('data.replayed', false);

        $waitUseLogsBefore = DB::table('room_state_logs')
            ->where('room_id', $roomId)
            ->where('to_status', 'WAIT_USE')
            ->count();

        $this->postJson('/api/callback/wechat/pay', $payload)
            ->assertOk()
            ->assertJsonPath('data.replayed', true);

        $this->assertSame(1, $waitUseLogsBefore);
        $this->assertSame(
            1,
            DB::table('room_state_logs')->where('room_id', $roomId)->where('to_status', 'WAIT_USE')->count()
        );
        $this->assertSame(
            1,
            DB::table('payment_transactions')->where('order_no', $order['order_no'])->where('status', 'SUCCEEDED')->count()
        );
    }

    public function test_failed_device_ack_rolls_order_and_room_back_to_wait_use(): void
    {
        [$roomId, $deviceId] = $this->createRoomWithDevice('ACK-FAIL-A01', 'ack-fail');
        $order = $this->createBookingOrder($roomId, 'ack-fail');
        $this->markOrderPaid($order['order_no'], 'ack-fail');
        $commandNo = $this->startOrder($order['order_no'], '2030-06-10 10:05:30');

        $receipt = $this->postJson('/api/callback/devices/receipts/k500', [
            'device_id' => $deviceId,
            'receipt_no' => 'receipt-ack-fail-001',
            'command_no' => $commandNo,
            'result' => 'failed',
            'online_status' => 'online',
        ]);

        $receipt
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'handled');

        $this->assertDatabaseHas('device_commands', [
            'command_no' => $commandNo,
            'status' => 'FAILED',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $order['order_no'],
            'status' => 'WAIT_USE',
        ]);
        $this->assertSame(
            'WAIT_USE',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );
        $this->assertDatabaseHas('order_operation_logs', [
            'order_no' => $order['order_no'],
            'operation_type' => 'rollback_start_failure',
        ]);
    }

    public function test_timed_out_device_command_rolls_order_and_room_back_to_wait_use(): void
    {
        [$roomId] = $this->createRoomWithDevice('TIMEOUT-A01', 'timeout');
        $order = $this->createBookingOrder($roomId, 'timeout');
        $this->markOrderPaid($order['order_no'], 'timeout');
        $commandNo = $this->startOrder($order['order_no'], '2030-06-10 10:05:30');

        DB::table('device_commands')
            ->where('command_no', $commandNo)
            ->update([
                'updated_at' => '2030-06-10 10:05:30',
            ]);

        $timedOut = $this->app->make(DeviceCommandTimeoutScanTask::class)
            ->run(new DateTimeImmutable('2030-06-10 10:06:00'));

        $this->assertSame([$commandNo], $timedOut);
        $this->assertDatabaseHas('device_commands', [
            'command_no' => $commandNo,
            'status' => 'TIMEOUT',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $order['order_no'],
            'status' => 'WAIT_USE',
        ]);
        $this->assertSame(
            'WAIT_USE',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );
    }

    public function test_duplicate_device_receipt_does_not_duplicate_ack_side_effects(): void
    {
        [$roomId, $deviceId] = $this->createRoomWithDevice('ACK-DUP-A01', 'ack-dup');
        $order = $this->createBookingOrder($roomId, 'ack-dup');
        $this->markOrderPaid($order['order_no'], 'ack-dup');
        $commandNo = $this->startOrder($order['order_no'], '2030-06-10 10:05:30');

        $payload = [
            'device_id' => $deviceId,
            'receipt_no' => 'receipt-ack-dup-001',
            'command_no' => $commandNo,
            'result' => 'success',
            'online_status' => 'online',
        ];

        $this->postJson('/api/callback/devices/receipts/k500', $payload)
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'handled');

        $this->postJson('/api/callback/devices/receipts/k500', $payload)
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'duplicate');

        $this->assertSame(
            1,
            DB::table('device_receipts')->where('command_no', $commandNo)->where('receipt_no', 'receipt-ack-dup-001')->count()
        );
        $this->assertDatabaseHas('device_commands', [
            'command_no' => $commandNo,
            'status' => 'ACKED',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $order['order_no'],
            'status' => 'IN_USE',
        ]);
    }

    public function test_duplicate_complete_order_does_not_duplicate_settlement_or_room_finish_side_effects(): void
    {
        [$roomId, $deviceId] = $this->createRoomWithDevice('COMPLETE-DUP-A01', 'complete-dup');
        $order = $this->createBookingOrder($roomId, 'complete-dup');
        $this->markOrderPaid($order['order_no'], 'complete-dup');
        $commandNo = $this->startOrder($order['order_no'], '2030-06-10 10:05:30');

        $this->postJson('/api/callback/devices/receipts/k500', [
            'device_id' => $deviceId,
            'receipt_no' => 'receipt-complete-dup-001',
            'command_no' => $commandNo,
            'result' => 'success',
            'online_status' => 'online',
        ])->assertStatus(202);

        /** @var OrderApplicationService $orderService */
        $orderService = app(OrderApplicationService::class);
        $orderService->confirmFinish($order['order_no'], [
            'finish_reason' => 'session_end',
            'operator_type' => 'system',
            'occurred_at' => '2030-06-10 12:00:00',
        ]);

        $orderService->completeOrder($order['order_no'], [
            'operator_type' => 'merchant',
            'operator_id' => 9001,
            'occurred_at' => '2030-06-10 12:00:00',
        ]);

        try {
            $orderService->completeOrder($order['order_no'], [
                'operator_type' => 'merchant',
                'operator_id' => 9001,
                'occurred_at' => '2030-06-10 12:01:00',
            ]);
            $this->fail('Expected duplicate completeOrder() call to be rejected.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('cannot be completed', $exception->getMessage());
        }

        $this->assertDatabaseHas('orders', [
            'order_no' => $order['order_no'],
            'status' => 'COMPLETED',
        ]);
        $this->assertSame(
            1,
            DB::table('billing_snapshots')->where('order_no', $order['order_no'])->where('snapshot_type', 'settlement')->count()
        );
        $this->assertSame(
            1,
            DB::table('room_state_logs')->where('room_id', $roomId)->where('to_status', 'WAIT_CLEAN')->count()
        );
    }

    /**
     * @return array{0:int,1:int}
     */
    private function createRoomWithDevice(string $roomName, string $suffix): array
    {
        $roomId = $this->createRoom($roomName);

        $device = $this->postJson('/api/admin/devices', [
            'device_no' => 'DEV-' . strtoupper($suffix) . '-001',
            'name' => 'Door Lock ' . $suffix,
            'store_id' => 1,
            'device_kind' => 'room_device',
            'device_type' => 'access_control',
            'device_type_code' => 'door_lock',
            'status' => 'active',
            'online_status' => 'online',
            'serial_no' => 'LOCK-' . strtoupper($suffix) . '-001',
            'protocol' => [
                'name' => 'MQTT Lock Protocol',
                'protocol_type' => 'mqtt',
                'protocol_profile_code' => 'mqtt_standard',
                'gateway_type_code' => 'mqtt',
                'enabled_flag' => true,
                'config' => [
                    'topic' => '/stores/1/devices/lock',
                ],
            ],
        ]);

        $device->assertCreated();
        $deviceId = (int) $device->json('data.device.id');

        $this->postJson('/api/admin/devices/' . $deviceId . '/bind-room', [
            'room_id' => $roomId,
            'metadata' => [
                'source' => 'failure_e2e',
            ],
        ])->assertOk();

        return [$roomId, $deviceId];
    }

    private function createRoom(string $roomName): int
    {
        $response = $this->postJson('/api/admin/rooms', [
            'store_id' => 1,
            'room_type_id' => 11,
            'name' => $roomName,
            'code' => 'ROOM-' . strtoupper($roomName),
            'capacity' => 6,
            'status' => 'published',
            'sort' => 10,
            'enabled_flag' => true,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.current_state.status', 'IDLE');

        return (int) $response->json('data.id');
    }

    /**
     * @return array{lock_no:string,lock_token:string}
     */
    private function createLock(int $roomId, string $suffix): array
    {
        $response = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 1,
            'room_id' => $roomId,
            'start_at' => '2030-06-10 10:00:00',
            'end_at' => '2030-06-10 12:00:00',
            'hold_seconds' => 600,
            'hold_base_at' => '2030-06-10 09:55:00',
            'idempotency_key' => 'lock-' . $suffix,
            'business_hours' => [
                ['start' => '09:00', 'end' => '23:00'],
            ],
        ]);

        $response->assertCreated();

        return [
            'lock_no' => (string) $response->json('data.lock_no'),
            'lock_token' => (string) $response->json('data.lock_token'),
        ];
    }

    /**
     * @return array{order_no:string,lock_no:string,lock_token:string}
     */
    private function createBookingOrder(int $roomId, string $suffix): array
    {
        $lock = $this->createLock($roomId, $suffix);

        $response = $this->postJson('/api/user/orders', [
            'room_id' => $roomId,
            'store_id' => 1,
            'member_id' => 1001,
            'lock_no' => $lock['lock_no'],
            'lock_token' => $lock['lock_token'],
            'idempotency_key' => 'order-' . $suffix,
            'time_range' => [
                'start_at' => '2030-06-10 10:00:00',
                'end_at' => '2030-06-10 12:00:00',
            ],
            'price_snapshot' => [
                'room_name' => 'Room ' . $suffix,
                'store_name' => 'E2E Store',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.order.status', 'PENDING_PAYMENT');

        return [
            'order_no' => (string) $response->json('data.order.orderNo'),
            'lock_no' => $lock['lock_no'],
            'lock_token' => $lock['lock_token'],
        ];
    }

    /**
     * @return array{payment_transaction_no:string,payment_order_no:string,out_trade_no:string}
     */
    private function createPayment(string $orderNo, string $suffix): array
    {
        $response = $this->postJson('/api/user/orders/' . $orderNo . '/pay', [
            'amount' => '66.00',
            'channel' => 'fake_payment',
            'payer_id' => 'member-1001',
            'idempotency_key' => 'pay-' . $suffix,
            'metadata' => [
                'client' => 'miniapp',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.payment_transaction.status', 'PENDING');

        return [
            'payment_transaction_no' => (string) $response->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => (string) $response->json('data.payment_transaction.payment_order_no'),
            'out_trade_no' => (string) $response->json('data.payment_transaction.out_trade_no'),
        ];
    }

    private function markOrderPaid(string $orderNo, string $suffix): void
    {
        $payment = $this->createPayment($orderNo, $suffix);

        $this->postJson('/api/callback/wechat/pay', $this->signWechatPayload([
            'payment_transaction_no' => $payment['payment_transaction_no'],
            'payment_order_no' => $payment['payment_order_no'],
            'out_trade_no' => $payment['out_trade_no'],
            'transaction_id' => 'wx-' . $suffix,
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ]))
            ->assertOk()
            ->assertJsonPath('data.callback_type', 'pay');
    }

    private function startOrder(string $orderNo, string $occurredAt): string
    {
        /** @var OrderApplicationService $orderService */
        $orderService = app(OrderApplicationService::class);

        $result = $orderService->startOrder($orderNo, [
            'device_command_no' => 'CMD-' . $orderNo,
            'operator_type' => 'system',
            'occurred_at' => $occurredAt,
        ]);

        $this->assertSame('IN_USE', $result['order']->status);

        return (string) DB::table('device_commands')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->value('command_no');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function signWechatPayload(array $payload): array
    {
        $signature = $this->app->make(WechatCallbackSignatureService::class)->sign($payload);

        return $payload + ['sign' => $signature];
    }

    private function seedStoreRoomAndBilling(): void
    {
        DB::table('stores')->insert([
            'id' => 1,
            'franchisee_id' => 100,
            'code' => 'STORE-E2E-001',
            'name' => 'E2E Store',
            'status' => 'published',
            'open_status' => 'open',
            'primary_business_type' => 'entertainment',
            'store_types' => json_encode(['billiards'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('room_types')->insert([
            'id' => 11,
            'store_id' => 1,
            'name' => 'Billiards Small',
            'code' => 'billiards-small',
            'business_type' => 'billiards',
            'size_type' => 'small',
            'enabled_flag' => 1,
            'sort' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rule = BillingRuleModel::query()->create([
            'rule_no' => 'RULE-E2E-001',
            'scope_type' => 'store',
            'store_id' => 1,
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
