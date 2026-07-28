<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\EndToEnd;

use App\Modules\Billing\Infrastructure\Models\BillingRuleModel;
use App\Modules\Billing\Infrastructure\Models\PriceTimeRangeModel;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\Payment\Application\Services\WechatCallbackSignatureService;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoomToOrderCompletionFlowTest extends TestCase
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

    public function test_room_to_order_completion_minimum_e2e_flow_runs_through_payment_device_and_billing(): void
    {
        $roomCreate = $this->postJson('/api/admin/rooms', [
            'store_id' => 1,
            'room_type_id' => 11,
            'name' => 'E2E-A01',
            'code' => 'ROOM-E2E-A01',
            'capacity' => 6,
            'status' => 'published',
            'sort' => 10,
            'enabled_flag' => true,
        ]);

        $roomCreate
            ->assertCreated()
            ->assertJsonPath('data.current_state.status', 'IDLE');

        $roomId = (int) $roomCreate->json('data.id');

        $device = $this->postJson('/api/admin/devices', [
            'device_no' => 'DEV-E2E-001',
            'name' => 'E2E Door Lock',
            'store_id' => 1,
            'device_kind' => 'room_device',
            'device_type' => 'access_control',
            'device_type_code' => 'door_lock',
            'status' => 'active',
            'online_status' => 'online',
            'serial_no' => 'LOCK-E2E-001',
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

        $device
            ->assertCreated()
            ->assertJsonPath('data.protocol.gateway_type_code', 'mqtt');

        $deviceId = (int) $device->json('data.device.id');

        $bindRoom = $this->postJson('/api/admin/devices/' . $deviceId . '/bind-room', [
            'room_id' => $roomId,
            'metadata' => [
                'source' => 'e2e_flow',
            ],
        ]);

        $bindRoom
            ->assertOk()
            ->assertJsonPath('data.binding.room_id', $roomId);

        $availableSlots = $this->getJson(
            '/api/user/rooms/' . $roomId . '/available-slots?start_at=2030-06-10 10:00:00&slot_count=2&interval_minutes=30&slot_duration_minutes=30&business_hours[0][start]=10:00&business_hours[0][end]=12:00'
        );

        $availableSlots
            ->assertOk()
            ->assertJsonPath('data.available_slots.0.is_available', true);

        $lock = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 1,
            'room_id' => $roomId,
            'start_at' => '2030-06-10 10:00:00',
            'end_at' => '2030-06-10 12:00:00',
            'hold_seconds' => 600,
            'hold_base_at' => '2030-06-10 09:55:00',
            'idempotency_key' => 'e2e-lock-001',
            'business_hours' => [
                ['start' => '09:00', 'end' => '23:00'],
            ],
        ]);

        $lock
            ->assertCreated()
            ->assertJsonPath('data.accepted', true);

        $order = $this->postJson('/api/user/orders', [
            'room_id' => $roomId,
            'store_id' => 1,
            'member_id' => 1001,
            'lock_no' => $lock->json('data.lock_no'),
            'lock_token' => $lock->json('data.lock_token'),
            'idempotency_key' => 'e2e-order-001',
            'time_range' => [
                'start_at' => '2030-06-10 10:00:00',
                'end_at' => '2030-06-10 12:00:00',
            ],
            'price_snapshot' => [
                'room_name' => 'E2E-A01',
                'store_name' => 'E2E Store',
            ],
        ]);

        $order
            ->assertCreated()
            ->assertJsonPath('data.order.status', 'PENDING_PAYMENT')
            ->assertJsonPath('data.billing_snapshot.snapshot_type', 'preview');

        $orderNo = (string) $order->json('data.order.orderNo');
        $previewSnapshotId = (string) $order->json('data.billing_snapshot.billing_snapshot_id');

        $initialRoomState = DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state');
        $this->assertSame('IDLE', $initialRoomState === null ? 'IDLE' : (string) $initialRoomState);

        $payment = $this->postJson('/api/user/orders/' . $orderNo . '/pay', [
            'amount' => '66.00',
            'channel' => 'fake_payment',
            'payer_id' => 'member-1001',
            'idempotency_key' => 'e2e-pay-001',
            'metadata' => [
                'client' => 'miniapp',
            ],
        ]);

        $payment
            ->assertCreated()
            ->assertJsonPath('data.payment_transaction.status', 'PENDING');

        $callbackPayload = $this->signWechatPayload([
            'payment_transaction_no' => (string) $payment->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => (string) $payment->json('data.payment_transaction.payment_order_no'),
            'out_trade_no' => (string) $payment->json('data.payment_transaction.out_trade_no'),
            'transaction_id' => 'wx-pay-e2e-001',
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ]);

        $callback = $this->postJson('/api/callback/wechat/pay', $callbackPayload);
        $callback
            ->assertOk()
            ->assertJsonPath('data.callback_type', 'pay')
            ->assertJsonPath('data.order_status', 'PAID');

        $this->assertSame(
            'WAIT_USE',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );
        $this->assertDatabaseHas('payment_transactions', [
            'order_no' => $orderNo,
            'status' => 'SUCCEEDED',
            'channel_code' => 'wechat',
        ]);

        /** @var OrderApplicationService $orderService */
        $orderService = app(OrderApplicationService::class);
        $startResult = $orderService->startOrder($orderNo, [
            'device_command_no' => 'CMD-E2E-001',
            'operator_type' => 'system',
            'occurred_at' => '2030-06-10 10:05:30',
        ]);
        $this->assertSame('IN_USE', $startResult['order']->status);

        $command = DB::table('device_commands')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($command);
        $this->assertSame('OPEN_DOOR', $command->command_type);
        $this->assertSame('SENT', $command->status);
        $this->assertSame('mqtt', $command->gateway_code);
        $this->assertSame($deviceId, (int) $command->device_id);

        $fakeMqttClient = $this->app->make(FakeMqttClient::class);
        $publishedMessages = $fakeMqttClient->publishedMessages();
        $this->assertCount(1, $publishedMessages);
        $this->assertSame('devices/' . $deviceId . '/open_door', $publishedMessages[0]['topic']);
        $this->assertSame($orderNo, $publishedMessages[0]['payload']['order_no']);
        $this->assertSame($deviceId, $publishedMessages[0]['payload']['device_id']);

        $this->assertSame(
            'IN_USE',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );

        $receipt = $this->postJson('/api/callback/devices/receipts/k500', [
            'device_id' => $deviceId,
            'receipt_no' => 'receipt-e2e-001',
            'command_no' => $command->command_no,
            'result' => 'success',
            'online_status' => 'online',
        ]);

        $receipt
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'handled')
            ->assertJsonPath('data.command_no', $command->command_no);

        $this->assertDatabaseHas('device_commands', [
            'command_no' => $command->command_no,
            'status' => 'ACKED',
        ]);
        $this->assertDatabaseHas('device_receipts', [
            'command_no' => $command->command_no,
            'receipt_no' => 'receipt-e2e-001',
        ]);

        $confirmResult = $orderService->confirmFinish($orderNo, [
            'finish_reason' => 'session_end',
            'operator_type' => 'system',
            'occurred_at' => '2030-06-10 12:00:00',
        ]);
        $this->assertSame('WAIT_FINAL_PAYMENT', $confirmResult['order']->status);

        $completeResult = $orderService->completeOrder($orderNo, [
            'operator_type' => 'merchant',
            'operator_id' => 9001,
            'occurred_at' => '2030-06-10 12:00:00',
        ]);
        $this->assertSame('COMPLETED', $completeResult['order']->status);

        $settlementSnapshotId = (string) ($completeResult['billing_snapshot']['billing_snapshot_id'] ?? '');
        $this->assertNotSame('', $settlementSnapshotId);
        $this->assertNotSame($previewSnapshotId, $settlementSnapshotId);

        $this->assertSame(
            'WAIT_CLEAN',
            (string) DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state')
        );
        $this->assertDatabaseHas('room_state_logs', [
            'room_id' => $roomId,
            'to_status' => 'WAIT_USE',
        ]);
        $this->assertDatabaseHas('room_state_logs', [
            'room_id' => $roomId,
            'to_status' => 'IN_USE',
        ]);
        $this->assertDatabaseHas('room_state_logs', [
            'room_id' => $roomId,
            'to_status' => 'WAIT_CLEAN',
        ]);
        $this->assertDatabaseHas('billing_snapshots', [
            'billing_snapshot_no' => $previewSnapshotId,
            'snapshot_type' => 'preview',
            'order_no' => $orderNo,
        ]);
        $this->assertDatabaseHas('billing_snapshots', [
            'billing_snapshot_no' => $settlementSnapshotId,
            'snapshot_type' => 'settlement',
            'order_no' => $orderNo,
        ]);
        $this->assertDatabaseHas('billing_details', [
            'billing_snapshot_id' => $settlementSnapshotId,
            'code' => 'time_slice',
        ]);

        $adminDetail = $this->getJson('/api/admin/orders/' . $orderNo);
        $adminDetail
            ->assertOk()
            ->assertJsonPath('data.detail.basic_info.status', 'COMPLETED')
            ->assertJsonPath('data.detail.billing_snapshot.created.billing_snapshot_id', $previewSnapshotId)
            ->assertJsonPath('data.detail.billing_snapshot.settlement.billing_snapshot_id', $settlementSnapshotId);

        $statusTimeline = $adminDetail->json('data.detail.status_timeline');
        $this->assertIsArray($statusTimeline);
        $this->assertSame('COMPLETED', $statusTimeline[array_key_last($statusTimeline)]['status'] ?? null);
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
