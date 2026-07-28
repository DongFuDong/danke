<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Payment\Infrastructure\Gateways;

use App\Modules\Payment\Domain\DTO\PaymentQueryDto;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;
use App\Modules\Payment\Domain\DTO\WriteOffRequestDto;
use App\Modules\Payment\Domain\DTO\WriteOffResultDto;
use App\Modules\Payment\Infrastructure\Gateways\FakePaymentGateway;
use PHPUnit\Framework\TestCase;

class FakePaymentGatewayTest extends TestCase
{
    public function test_fake_gateway_returns_unified_payment_and_refund_results(): void
    {
        $gateway = new FakePaymentGateway();

        $payment = $gateway->createPayment(new PaymentRequestDto(
            paymentOrderNo: 'PAY-1001',
            transactionNo: 'TXN-1001',
            outTradeNo: 'OUT-1001',
            amount: '88.00',
            scene: 'ORDER_CREATE',
        ));

        $query = $gateway->queryPayment(new PaymentQueryDto(
            paymentOrderNo: 'PAY-1001',
            transactionNo: 'TXN-1001',
            outTradeNo: 'OUT-1001',
        ));

        $refund = $gateway->refund(new RefundRequestDto(
            refundNo: 'REF-1001',
            transactionNo: 'TXN-1001',
            outTradeNo: 'OUT-1001',
            amount: '20.00',
            reason: 'test_refund',
        ));

        $refundQuery = $gateway->queryRefund(new RefundQueryDto(
            refundNo: 'REF-1001',
            transactionNo: 'TXN-1001',
            outTradeNo: 'OUT-1001',
        ));

        $this->assertTrue($payment->successful);
        $this->assertSame(PaymentResultDto::STATUS_PENDING, $payment->status);
        $this->assertSame('fake_payment', $payment->channelCode);
        $this->assertSame('fake-pay-OUT-1001', $payment->channelTradeNo);
        $this->assertSame('PAY-1001', $payment->rawPayload['pay_params']['payment_order_no']);

        $this->assertTrue($query->successful);
        $this->assertSame(PaymentResultDto::STATUS_SUCCEEDED, $query->status);

        $this->assertTrue($refund->successful);
        $this->assertSame(RefundResultDto::STATUS_SUCCEEDED, $refund->status);
        $this->assertSame('fake-refund-REF-1001', $refund->channelRefundNo);

        $this->assertTrue($refundQuery->successful);
        $this->assertSame(RefundResultDto::STATUS_SUCCEEDED, $refundQuery->status);
    }

    public function test_fake_gateway_supports_write_off_flow_for_tests(): void
    {
        $gateway = new FakePaymentGateway();
        $request = new WriteOffRequestDto(
            businessNo: 'BOOK-1001',
            assetCode: 'COUPON-1001',
            authCode: 'AUTH-1001',
            amount: '30.00',
        );

        $verify = $gateway->verify($request);
        $reserve = $gateway->reserve($request);
        $consume = $gateway->consume($request);
        $reverse = $gateway->reverse($request);

        $this->assertSame(WriteOffResultDto::STATUS_VERIFIED, $verify->status);
        $this->assertSame(WriteOffResultDto::STATUS_RESERVED, $reserve->status);
        $this->assertSame(WriteOffResultDto::STATUS_CONSUMED, $consume->status);
        $this->assertSame(WriteOffResultDto::STATUS_REVERSED, $reverse->status);
    }
}
