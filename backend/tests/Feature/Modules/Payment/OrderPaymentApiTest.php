<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Payment;

class OrderPaymentApiTest extends PaymentFeatureTestCase
{
    public function test_user_can_create_payment_transaction_for_pending_order(): void
    {
        $orderNo = $this->createPendingOrder('pay-create-001');

        $response = $this->postJson('/api/user/orders/' . $orderNo . '/pay', [
            'amount' => '66.00',
            'channel' => 'fake_payment',
            'payer_id' => 'member-1001',
            'idempotency_key' => 'pay-order-001',
            'metadata' => [
                'client' => 'miniapp',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 'created')
            ->assertJsonPath('data.replayed', false)
            ->assertJsonPath('data.order_no', $orderNo)
            ->assertJsonPath('data.payment_transaction.business_type', 'order')
            ->assertJsonPath('data.payment_transaction.business_no', $orderNo)
            ->assertJsonPath('data.payment_transaction.status', 'PENDING')
            ->assertJsonPath('data.payment_transaction.requested_amount', '66.00')
            ->assertJsonPath('data.pay_params.gateway', 'fake_payment');

        $paymentTransactionNo = $response->json('data.payment_transaction.payment_transaction_no');
        $paymentOrderNo = $response->json('data.payment_transaction.payment_order_no');

        $this->assertDatabaseHas('payment_transactions', [
            'payment_transaction_no' => $paymentTransactionNo,
            'payment_order_no' => $paymentOrderNo,
            'business_type' => 'order',
            'business_no' => $orderNo,
            'order_no' => $orderNo,
            'status' => 'PENDING',
            'channel_code' => 'fake_payment',
            'idempotency_key' => 'pay-order-001',
        ]);
        $this->assertDatabaseHas('idempotency_records', [
            'scope' => 'order_payment',
            'idempotency_key' => 'pay-order-001',
            'business_type' => 'order',
            'status' => 'succeeded',
        ]);
    }

    public function test_duplicate_payment_request_replays_existing_transaction(): void
    {
        $orderNo = $this->createPendingOrder('pay-replay-001');

        $payload = [
            'amount' => '66.00',
            'channel' => 'fake_payment',
            'idempotency_key' => 'pay-order-replay-001',
        ];

        $first = $this->postJson('/api/user/orders/' . $orderNo . '/pay', $payload);
        $second = $this->postJson('/api/user/orders/' . $orderNo . '/pay', $payload);

        $first->assertCreated();
        $second
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 'replayed')
            ->assertJsonPath('data.replayed', true)
            ->assertJsonPath(
                'data.payment_transaction.payment_transaction_no',
                $first->json('data.payment_transaction.payment_transaction_no')
            )
            ->assertJsonPath(
                'data.payment_transaction.payment_order_no',
                $first->json('data.payment_transaction.payment_order_no')
            );

        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseCount('idempotency_records', 1);
    }

    public function test_payment_request_rejects_amount_mismatch(): void
    {
        $orderNo = $this->createPendingOrder('pay-mismatch-001');

        $response = $this->postJson('/api/user/orders/' . $orderNo . '/pay', [
            'amount' => '68.00',
            'channel' => 'fake_payment',
            'idempotency_key' => 'pay-order-mismatch-001',
        ]);

        $response
            ->assertStatus(409)
            ->assertJsonPath('code', 150410)
            ->assertJsonPath('data.reason', 'amount_mismatch')
            ->assertJsonPath('data.order_no', $orderNo)
            ->assertJsonPath('data.expected_amount', '66.00')
            ->assertJsonPath('data.requested_amount', '68.00');

        $this->assertDatabaseCount('payment_transactions', 0);
    }
}
