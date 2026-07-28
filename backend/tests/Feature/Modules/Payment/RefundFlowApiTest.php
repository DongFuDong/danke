<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Payment;

use App\Modules\Order\Domain\Events\OrderRefunded;
use Illuminate\Support\Facades\Event;

class RefundFlowApiTest extends PaymentFeatureTestCase
{
    public function test_admin_can_create_refund_transaction_for_paid_order(): void
    {
        $prepared = $this->createPaidOrder('refund-create-001');
        $orderNo = $prepared['order_no'];
        $paymentResponse = $prepared['payment_response'];

        $response = $this->postJson('/api/admin/orders/' . $orderNo . '/refunds', [
            'amount' => '66.00',
            'reason' => 'user_cancelled',
            'idempotency_key' => 'refund-order-001',
            'metadata' => [
                'source' => 'admin_panel',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 'created')
            ->assertJsonPath('data.replayed', false)
            ->assertJsonPath('data.order_no', $orderNo)
            ->assertJsonPath('data.refund_transaction.status', 'PENDING')
            ->assertJsonPath('data.refund_transaction.requested_amount', '66.00');

        $this->assertDatabaseHas('refund_transactions', [
            'order_no' => $orderNo,
            'payment_transaction_no' => $paymentResponse->json('data.payment_transaction.payment_transaction_no'),
            'payment_order_no' => $paymentResponse->json('data.payment_transaction.payment_order_no'),
            'status' => 'PENDING',
            'business_type' => 'order',
            'business_no' => $orderNo,
            'idempotency_key' => 'refund-order-001',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'REFUNDING',
        ]);
        $this->assertDatabaseHas('order_operation_logs', [
            'order_no' => $orderNo,
            'operation_type' => 'request_refund_admin',
        ]);
    }

    public function test_refund_callback_marks_refund_succeeded_and_dispatches_refund_event(): void
    {
        Event::fake();

        $prepared = $this->createPaidOrder('refund-callback-001');
        $orderNo = $prepared['order_no'];

        $refundCreate = $this->postJson('/api/admin/orders/' . $orderNo . '/refunds', [
            'amount' => '66.00',
            'reason' => 'device_failure',
            'idempotency_key' => 'refund-order-callback-001',
        ]);
        $refundCreate->assertCreated();

        $payload = $this->signWechatPayload([
            'refund_transaction_no' => (string) $refundCreate->json('data.refund_transaction.refund_transaction_no'),
            'refund_no' => (string) $refundCreate->json('data.refund_transaction.refund_no'),
            'refund_id' => 'wx-refund-001',
            'refund_amount' => '66.00',
            'occurred_at' => '2030-06-10 10:10:00',
        ]);

        $response = $this->postJson('/api/callback/wechat/refund', $payload);

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.callback_type', 'refund')
            ->assertJsonPath('data.replayed', false)
            ->assertJsonPath('data.already_refunded', false)
            ->assertJsonPath('data.status', 'SUCCEEDED')
            ->assertJsonPath('data.order_no', $orderNo)
            ->assertJsonPath('data.channel_refund_no', 'wx-refund-001');

        $this->assertDatabaseHas('refund_transactions', [
            'refund_transaction_no' => $refundCreate->json('data.refund_transaction.refund_transaction_no'),
            'status' => 'SUCCEEDED',
            'channel_refund_no' => 'wx-refund-001',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'REFUNDED',
        ]);
        $this->assertDatabaseHas('payment_callback_logs', [
            'callback_type' => 'refund',
            'status' => 'PROCESSED',
            'signature_verified' => 1,
        ]);

        Event::assertDispatched(OrderRefunded::class, function (OrderRefunded $event) use ($orderNo): bool {
            return $event->orderNo === $orderNo
                && ($event->context['channel_refund_no'] ?? null) === 'wx-refund-001';
        });
    }

    public function test_duplicate_refund_callback_replays_success_without_duplicate_refund_transition(): void
    {
        Event::fake();

        $prepared = $this->createPaidOrder('refund-callback-002');
        $orderNo = $prepared['order_no'];

        $refundCreate = $this->postJson('/api/admin/orders/' . $orderNo . '/refunds', [
            'amount' => '66.00',
            'idempotency_key' => 'refund-order-callback-002',
        ]);
        $refundCreate->assertCreated();

        $payload = $this->signWechatPayload([
            'refund_transaction_no' => (string) $refundCreate->json('data.refund_transaction.refund_transaction_no'),
            'refund_no' => (string) $refundCreate->json('data.refund_transaction.refund_no'),
            'refund_id' => 'wx-refund-002',
            'refund_amount' => '66.00',
            'occurred_at' => '2030-06-10 10:11:00',
        ]);

        $this->postJson('/api/callback/wechat/refund', $payload)->assertOk();
        $response = $this->postJson('/api/callback/wechat/refund', $payload);

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.callback_type', 'refund')
            ->assertJsonPath('data.replayed', true);

        $this->assertDatabaseCount('refund_transactions', 1);
        $this->assertDatabaseHas('payment_callback_logs', [
            'callback_type' => 'refund',
            'status' => 'REPLAYED',
        ]);
        Event::assertDispatchedTimes(OrderRefunded::class, 1);
    }

    public function test_refund_callback_rejects_amount_mismatch_and_keeps_refund_pending(): void
    {
        $prepared = $this->createPaidOrder('refund-callback-003');
        $orderNo = $prepared['order_no'];

        $refundCreate = $this->postJson('/api/admin/orders/' . $orderNo . '/refunds', [
            'amount' => '66.00',
            'idempotency_key' => 'refund-order-callback-003',
        ]);
        $refundCreate->assertCreated();

        $payload = $this->signWechatPayload([
            'refund_transaction_no' => (string) $refundCreate->json('data.refund_transaction.refund_transaction_no'),
            'refund_no' => (string) $refundCreate->json('data.refund_transaction.refund_no'),
            'refund_id' => 'wx-refund-003',
            'refund_amount' => '65.00',
            'occurred_at' => '2030-06-10 10:12:00',
        ]);

        $response = $this->postJson('/api/callback/wechat/refund', $payload);

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 150431)
            ->assertJsonPath('data.reason', 'amount_mismatch')
            ->assertJsonPath('data.expected_amount', '66.00')
            ->assertJsonPath('data.requested_amount', '65.00');

        $this->assertDatabaseHas('refund_transactions', [
            'refund_transaction_no' => $refundCreate->json('data.refund_transaction.refund_transaction_no'),
            'status' => 'PENDING',
        ]);
        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'REFUNDING',
        ]);
        $this->assertDatabaseHas('payment_callback_logs', [
            'callback_type' => 'refund',
            'status' => 'FAILED',
        ]);
    }
}
