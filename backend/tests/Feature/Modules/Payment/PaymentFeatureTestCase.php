<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Payment;

use App\Modules\Payment\Application\Services\WechatCallbackSignatureService;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class PaymentFeatureTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(LockStoreInterface::class, ArrayLockStore::class);

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('payment_callback_logs');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('refund_transactions');
        Schema::dropIfExists('idempotency_records');
        Schema::dropIfExists('users');
        Schema::dropIfExists('order_operation_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_state_logs');
        Schema::dropIfExists('order_amount_snapshots');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('booking_rules');
        Schema::dropIfExists('booking_locks');
        Schema::dropIfExists('migrations');
        Schema::enableForeignKeyConstraints();

        Artisan::call('migrate:install');
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_06_02_000100_create_idempotency_records_table.php',
            '--realpath' => false,
            '--force' => true,
        ]);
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
            '--path' => 'database/migrations/payment',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    protected function createPendingOrder(string $idempotencyKey): string
    {
        $lock = $this->postJson('/api/user/bookings/lock', [
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2030-06-10 10:00:00',
            'end_at' => '2030-06-10 12:00:00',
            'hold_seconds' => 600,
            'hold_base_at' => '2030-06-10 09:55:00',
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
                'start_at' => '2030-06-10 10:00:00',
                'end_at' => '2030-06-10 12:00:00',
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

    protected function createPaymentTransaction(
        string $orderNo,
        string $idempotencyKey,
        string $amount = '66.00',
    ): TestResponse {
        $response = $this->postJson('/api/user/orders/' . $orderNo . '/pay', [
            'amount' => $amount,
            'channel' => 'fake_payment',
            'payer_id' => 'member-1001',
            'idempotency_key' => $idempotencyKey,
            'metadata' => [
                'client' => 'miniapp',
            ],
        ]);

        $response->assertCreated();

        return $response;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function signWechatPayload(array $payload): array
    {
        $signature = $this->app->make(WechatCallbackSignatureService::class)->sign($payload);

        return $payload + ['sign' => $signature];
    }

    /**
     * @return array{order_no:string,payment_response:TestResponse}
     */
    protected function createPaidOrder(string $idempotencyKey): array
    {
        $orderNo = $this->createPendingOrder($idempotencyKey);
        $paymentResponse = $this->createPaymentTransaction($orderNo, 'pay-' . $idempotencyKey);
        $callbackPayload = $this->signWechatPayload([
            'payment_transaction_no' => (string) $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => (string) $paymentResponse->json('data.payment_transaction.payment_order_no'),
            'out_trade_no' => (string) $paymentResponse->json('data.payment_transaction.out_trade_no'),
            'transaction_id' => 'wx-pay-' . $idempotencyKey,
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ]);

        $this->postJson('/api/callback/wechat/pay', $callbackPayload)
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.callback_type', 'pay');

        return [
            'order_no' => $orderNo,
            'payment_response' => $paymentResponse,
        ];
    }
}
