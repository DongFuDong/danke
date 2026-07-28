<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Payment;

use App\Modules\Order\Domain\Events\OrderPaid;
use Illuminate\Support\Facades\Event;

class WechatPaymentCallbackApiTest extends PaymentFeatureTestCase
{
    public function test_first_payment_callback_marks_transaction_paid_and_dispatches_order_paid(): void
    {
        Event::fake();

        $orderNo = $this->createPendingOrder('callback-pay-001');
        $paymentResponse = $this->createPaymentTransaction($orderNo, 'callback-pay-order-001');

        $payload = $this->signWechatPayload([
            'payment_transaction_no' => (string) $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => (string) $paymentResponse->json('data.payment_transaction.payment_order_no'),
            'out_trade_no' => (string) $paymentResponse->json('data.payment_transaction.out_trade_no'),
            'transaction_id' => 'wx-transaction-001',
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ]);

        $response = $this->postJson('/api/callback/wechat/pay', $payload);

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.callback_type', 'pay')
            ->assertJsonPath('data.replayed', false)
            ->assertJsonPath('data.already_paid', false)
            ->assertJsonPath('data.status', 'SUCCEEDED')
            ->assertJsonPath('data.order_no', $orderNo)
            ->assertJsonPath('data.order_status', 'PAID');

        $this->assertDatabaseHas('payment_transactions', [
            'payment_transaction_no' => $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'status' => 'SUCCEEDED',
            'channel_trade_no' => 'wx-transaction-001',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'PAID',
        ]);
        $this->assertDatabaseHas('payment_callback_logs', [
            'payment_transaction_no' => $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'callback_type' => 'pay',
            'status' => 'PROCESSED',
            'signature_verified' => 1,
        ]);
        $this->assertDatabaseHas('idempotency_records', [
            'scope' => 'wechat_pay_callback',
            'status' => 'succeeded',
        ]);

        Event::assertDispatched(OrderPaid::class, function (OrderPaid $event) use ($orderNo): bool {
            return $event->orderNo === $orderNo
                && ($event->context['payment_order_no'] ?? null) !== null
                && ($event->context['channel_trade_no'] ?? null) === 'wx-transaction-001';
        });
    }

    public function test_duplicate_payment_callback_returns_success_without_duplicate_business_processing(): void
    {
        Event::fake();

        $orderNo = $this->createPendingOrder('callback-pay-002');
        $paymentResponse = $this->createPaymentTransaction($orderNo, 'callback-pay-order-002');
        $payload = $this->signWechatPayload([
            'payment_transaction_no' => (string) $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => (string) $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'out_trade_no' => (string) $paymentResponse->json('data.payment_transaction.out_trade_no'),
            'transaction_id' => 'wx-transaction-002',
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:06:00',
        ]);

        $this->postJson('/api/callback/wechat/pay', $payload)->assertOk();
        $response = $this->postJson('/api/callback/wechat/pay', $payload);

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.callback_type', 'pay')
            ->assertJsonPath('data.replayed', true);

        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'PAID',
        ]);
        $this->assertDatabaseCount('idempotency_records', 2);
        $this->assertDatabaseHas('payment_callback_logs', [
            'payment_transaction_no' => $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'callback_type' => 'pay',
            'status' => 'REPLAYED',
        ]);

        Event::assertDispatchedTimes(OrderPaid::class, 1);
    }

    public function test_payment_callback_rejects_amount_mismatch_and_logs_failure(): void
    {
        $orderNo = $this->createPendingOrder('callback-pay-003');
        $paymentResponse = $this->createPaymentTransaction($orderNo, 'callback-pay-order-003');
        $payload = $this->signWechatPayload([
            'payment_transaction_no' => (string) $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => (string) $paymentResponse->json('data.payment_transaction.payment_order_no'),
            'out_trade_no' => (string) $paymentResponse->json('data.payment_transaction.out_trade_no'),
            'transaction_id' => 'wx-transaction-003',
            'amount' => '65.00',
            'occurred_at' => '2030-06-10 10:07:00',
        ]);

        $response = $this->postJson('/api/callback/wechat/pay', $payload);

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 150431)
            ->assertJsonPath('data.reason', 'amount_mismatch')
            ->assertJsonPath('data.expected_amount', '66.00')
            ->assertJsonPath('data.requested_amount', '65.00');

        $this->assertDatabaseHas('payment_transactions', [
            'payment_transaction_no' => $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'status' => 'PENDING',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'PENDING_PAYMENT',
        ]);
        $this->assertDatabaseHas('payment_callback_logs', [
            'payment_transaction_no' => $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'callback_type' => 'pay',
            'status' => 'FAILED',
        ]);
    }
}
