<?php

declare(strict_types=1);

use App\Modules\Payment\Application\Services\WechatCallbackSignatureService;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../backend/vendor/autoload.php';

$app = require __DIR__ . '/../backend/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app->instance(LockStoreInterface::class, new ArrayLockStore());

$timestamp = date('Ymd-His');
$prefix = 'E2E-' . $timestamp;
$now = now();
$baseDate = now()->addDay()->format('Y-m-d');
$startAt = $baseDate . ' 10:00:00';
$endAt = $baseDate . ' 11:00:00';
$holdBaseAt = now()->format('Y-m-d H:i:s');

function requestJson(string $method, string $uri, array $payload = [], array $headers = []): array
{
    $request = Illuminate\Http\Request::create(
        $uri,
        $method,
        [],
        [],
        [],
        [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ] + $headers,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
    );
    $request->headers->set('Accept', 'application/json');
    $request->headers->set('Content-Type', 'application/json');

    $response = app()->handle($request);
    $content = $response->getContent() ?: '';
    $json = $content !== '' ? json_decode($content, true) : null;

    if (! is_array($json)) {
        $json = ['raw' => $content];
    }

    return [
        'status' => $response->getStatusCode(),
        'json' => $json,
    ];
}

function assertStatus(array $response, array $allowed, string $label): void
{
    if (! in_array($response['status'], $allowed, true)) {
        throw new RuntimeException($label . ' failed: HTTP ' . $response['status'] . ' ' . json_encode($response['json'], JSON_UNESCAPED_UNICODE));
    }
}

$storeId = DB::table('stores')->insertGetId([
    'franchisee_id' => 100,
    'code' => $prefix . '-STORE',
    'name' => $prefix . ' 本地联调门店',
    'status' => 'published',
    'open_status' => 'open',
    'primary_business_type' => 'entertainment',
    'store_types' => json_encode(['entertainment_space'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'contact_name' => '本地测试',
    'contact_mobile' => '13800000001',
    'meta' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'created_at' => $now,
    'updated_at' => $now,
]);

$roomTypeId = DB::table('room_types')->insertGetId([
    'store_id' => $storeId,
    'name' => $prefix . ' K歌包间',
    'code' => $prefix . '-ROOM-TYPE',
    'business_type' => 'entertainment_space',
    'size_type' => 'small',
    'enabled_flag' => 1,
    'sort' => 1,
    'created_at' => $now,
    'updated_at' => $now,
]);

$roomId = DB::table('rooms')->insertGetId([
    'store_id' => $storeId,
    'room_type_id' => $roomTypeId,
    'name' => $prefix . ' 测试房间',
    'code' => $prefix . '-ROOM',
    'capacity' => 6,
    'status' => 'published',
    'sort' => 1,
    'enabled_flag' => 1,
    'display_meta' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'created_at' => $now,
    'updated_at' => $now,
]);

DB::table('room_status_projections')->updateOrInsert(
    ['room_id' => $roomId],
    [
        'store_id' => $storeId,
        'current_state' => 'IDLE',
        'current_order_id' => null,
        'state_version' => 0,
        'last_action' => 'e2e_seed',
        'source' => 'e2e_local_test',
        'last_operator_type' => 'system',
        'last_changed_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ],
);

$billingRuleId = DB::table('billing_rules')->insertGetId([
    'rule_no' => $prefix . '-RULE',
    'scope_type' => 'store',
    'store_id' => $storeId,
    'category_id' => null,
    'room_id' => null,
    'billing_strategy' => 'minute',
    'business_type' => 'general',
    'version' => 1,
    'effective_from' => $now,
    'effective_to' => null,
    'enabled_flag' => 1,
    'priority' => 100,
    'meta' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'created_at' => $now,
    'updated_at' => $now,
]);

DB::table('price_time_ranges')->insert([
    'billing_rule_id' => $billingRuleId,
    'weekday' => null,
    'start_time' => '00:00:00',
    'end_time' => '00:00:00',
    'price_type' => 'minute',
    'hourly_price' => '30.00',
    'price_per_second_cent' => '0.8333',
    'package_price' => null,
    'package_minutes' => null,
    'deposit_amount' => '0.00',
    'minimum_charge_amount' => '0.00',
    'minimum_charge_duration_seconds' => 0,
    'duration_seconds' => 0,
    'sort_order' => 1,
    'enabled_flag' => 1,
    'meta' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'created_at' => $now,
    'updated_at' => $now,
]);

$deviceProtocolId = DB::table('device_protocols')->insertGetId([
    'protocol_no' => $prefix . '-PROTOCOL',
    'name' => 'E2E MQTT Protocol',
    'protocol_type' => 'mqtt',
    'protocol_profile_code' => 'mqtt_standard',
    'gateway_type_code' => 'mqtt',
    'enabled_flag' => 1,
    'config' => json_encode(['topic' => 'e2e/' . $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'metadata' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'created_at' => $now,
    'updated_at' => $now,
]);

$deviceId = DB::table('devices')->insertGetId([
    'device_no' => $prefix . '-DEV',
    'store_id' => $storeId,
    'device_protocol_id' => $deviceProtocolId,
    'name' => $prefix . ' 模拟控电箱',
    'device_kind' => 'room_device',
    'device_type' => 'access_control',
    'device_type_code' => 'door_lock',
    'status' => 'active',
    'online_status' => 'online',
    'gateway_type_code' => 'mqtt',
    'protocol_profile_code' => 'mqtt_standard',
    'serial_no' => $prefix . '-SN',
    'metadata' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'created_at' => $now,
    'updated_at' => $now,
]);

DB::table('device_binds')->insert([
    'device_id' => $deviceId,
    'binding_type' => 'room',
    'store_id' => $storeId,
    'room_id' => $roomId,
    'metadata' => json_encode(['e2e_prefix' => $prefix], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'active_flag' => 1,
    'bound_at' => $now,
    'created_at' => $now,
    'updated_at' => $now,
]);

$slots = requestJson('GET', '/api/user/rooms/' . $roomId . '/available-slots?start_at=' . rawurlencode($startAt) . '&slot_count=2&interval_minutes=30&slot_duration_minutes=30&business_hours[0][start]=00:00&business_hours[0][end]=23:59');
assertStatus($slots, [200], 'available slots');

$lock = requestJson('POST', '/api/user/bookings/lock', [
    'store_id' => $storeId,
    'room_id' => $roomId,
    'start_at' => $startAt,
    'end_at' => $endAt,
    'hold_seconds' => 3600,
    'hold_base_at' => $holdBaseAt,
    'idempotency_key' => $prefix . '-LOCK',
    'business_hours' => [
        ['start' => '00:00', 'end' => '23:59'],
    ],
]);
assertStatus($lock, [201], 'booking lock');

$order = requestJson('POST', '/api/user/orders', [
    'room_id' => $roomId,
    'store_id' => $storeId,
    'member_id' => 1001,
    'lock_no' => $lock['json']['data']['lock_no'] ?? null,
    'lock_token' => $lock['json']['data']['lock_token'] ?? null,
    'idempotency_key' => $prefix . '-ORDER',
    'source_channel' => 'local_e2e',
    'time_range' => [
        'start_at' => $startAt,
        'end_at' => $endAt,
    ],
    'price_snapshot' => [
        'room_name' => $prefix . ' 测试房间',
        'store_name' => $prefix . ' 本地联调门店',
    ],
]);
assertStatus($order, [201], 'create order');
$orderNo = (string) ($order['json']['data']['order']['orderNo'] ?? $order['json']['data']['order']['order_no'] ?? '');

$payment = requestJson('POST', '/api/user/orders/' . $orderNo . '/pay', [
    'amount' => '30.00',
    'channel' => 'fake_payment',
    'payer_id' => 'member-1001',
    'idempotency_key' => $prefix . '-PAY',
    'metadata' => ['client' => 'local_e2e'],
]);
assertStatus($payment, [201], 'create payment');
$paymentTx = $payment['json']['data']['payment_transaction'] ?? [];

$callbackPayload = [
    'payment_transaction_no' => (string) ($paymentTx['payment_transaction_no'] ?? ''),
    'payment_order_no' => (string) ($paymentTx['payment_order_no'] ?? ''),
    'out_trade_no' => (string) ($paymentTx['out_trade_no'] ?? ''),
    'transaction_id' => 'wx-local-' . $timestamp,
    'amount' => '30.00',
    'occurred_at' => now()->format('Y-m-d H:i:s'),
];
$callbackPayload['sign'] = app(WechatCallbackSignatureService::class)->sign($callbackPayload);
$payCallback = requestJson('POST', '/api/callback/wechat/pay', $callbackPayload);
assertStatus($payCallback, [200], 'pay callback');

$start = requestJson('POST', '/api/merchant/orders/manual-start', [
    'order_no' => $orderNo,
    'remark' => 'local_e2e_start',
]);
assertStatus($start, [200], 'merchant manual start');

$openDoor = requestJson('POST', '/api/merchant/orders/' . $orderNo . '/open-door', [
    'device_id' => $deviceId,
]);
assertStatus($openDoor, [200], 'merchant open door');
$commandNo = (string) ($openDoor['json']['data']['device_command']['command_no'] ?? '');

$receipt = requestJson('POST', '/api/callback/devices/receipts/k500', [
    'device_id' => $deviceId,
    'receipt_no' => $prefix . '-RECEIPT',
    'command_no' => $commandNo,
    'result' => 'success',
    'online_status' => 'online',
]);
assertStatus($receipt, [202], 'device receipt');

$finish = requestJson('POST', '/api/merchant/orders/' . $orderNo . '/finish', [
    'remark' => 'local_e2e_finish',
]);
assertStatus($finish, [200], 'merchant finish order');

$cleaningStart = requestJson('POST', '/api/merchant/cleaning/tasks/' . $roomId . '/start', [
    'remark' => 'local_e2e_cleaning_start',
]);
assertStatus($cleaningStart, [200], 'cleaning start');

$cleaningFinish = requestJson('POST', '/api/merchant/cleaning/tasks/' . $roomId . '/finish', [
    'remark' => 'local_e2e_cleaning_finish',
]);
assertStatus($cleaningFinish, [200], 'cleaning finish');

$adminLogin = requestJson('POST', '/api/admin/auth/login', [
    'username' => 'admin',
    'role' => 'platform_admin',
]);
assertStatus($adminLogin, [200], 'admin login');
$adminToken = (string) ($adminLogin['json']['data']['token'] ?? '');

$adminOrder = requestJson('GET', '/api/admin/orders/' . $orderNo, [], [
    'HTTP_AUTHORIZATION' => 'Bearer ' . $adminToken,
]);
assertStatus($adminOrder, [200], 'admin order detail');

$summary = [
    'prefix' => $prefix,
    'store_id' => $storeId,
    'store_name' => $prefix . ' 本地联调门店',
    'room_type_id' => $roomTypeId,
    'room_id' => $roomId,
    'room_name' => $prefix . ' 测试房间',
    'device_id' => $deviceId,
    'order_no' => $orderNo,
    'payment_transaction_no' => (string) ($paymentTx['payment_transaction_no'] ?? ''),
    'payment_order_no' => (string) ($paymentTx['payment_order_no'] ?? ''),
    'device_command_no' => $commandNo,
    'room_state' => DB::table('room_status_projections')->where('room_id', $roomId)->value('current_state'),
    'order_status' => DB::table('orders')->where('order_no', $orderNo)->value('status'),
    'payment_status' => DB::table('payment_transactions')->where('order_no', $orderNo)->value('status'),
    'room_state_logs' => DB::table('room_state_logs')->where('room_id', $roomId)->count(),
    'device_receipts' => DB::table('device_receipts')->where('command_no', $commandNo)->count(),
    'admin_order_http_status' => $adminOrder['status'],
];

echo json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
