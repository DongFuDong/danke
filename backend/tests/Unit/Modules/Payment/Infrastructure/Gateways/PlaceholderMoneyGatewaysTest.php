<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Payment\Infrastructure\Gateways;

use App\Modules\Payment\Domain\DTO\PaymentQueryDto;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;
use App\Modules\Payment\Domain\Gateways\MoneyChannelGateway;
use App\Modules\Payment\Infrastructure\Gateways\FuyouPayGateway;
use App\Modules\Payment\Infrastructure\Gateways\HuifuPayGateway;
use App\Modules\Payment\Infrastructure\Gateways\WechatPayGateway;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlaceholderMoneyGatewaysTest extends TestCase
{
    /**
     * @return iterable<string, array{0: MoneyChannelGateway, 1: string}>
     */
    public static function gatewayProvider(): iterable
    {
        yield 'wechat' => [new WechatPayGateway(), 'wechat_pay'];
        yield 'fuyou' => [new FuyouPayGateway(), 'fuyou_pay'];
        yield 'huifu' => [new HuifuPayGateway(), 'huifu_pay'];
    }

    #[DataProvider('gatewayProvider')]
    public function test_placeholder_gateway_uses_unified_payment_and_refund_result_dto(
        MoneyChannelGateway $gateway,
        string $channelCode,
    ): void {
        $payment = $gateway->createPayment(new PaymentRequestDto(
            paymentOrderNo: 'PAY-2001',
            transactionNo: 'TXN-2001',
            outTradeNo: 'OUT-2001',
            amount: '99.00',
        ));

        $paymentQuery = $gateway->queryPayment(new PaymentQueryDto(
            paymentOrderNo: 'PAY-2001',
            transactionNo: 'TXN-2001',
            outTradeNo: 'OUT-2001',
            channelTradeNo: 'CH-2001',
        ));

        $refund = $gateway->refund(new RefundRequestDto(
            refundNo: 'REF-2001',
            transactionNo: 'TXN-2001',
            outTradeNo: 'OUT-2001',
            amount: '10.00',
        ));

        $refundQuery = $gateway->queryRefund(new RefundQueryDto(
            refundNo: 'REF-2001',
            transactionNo: 'TXN-2001',
            outTradeNo: 'OUT-2001',
            channelRefundNo: 'RF-2001',
        ));

        $this->assertSame($channelCode, $gateway->channelCode());

        $this->assertInstanceOf(PaymentResultDto::class, $payment);
        $this->assertSame(PaymentResultDto::STATUS_PLACEHOLDER, $payment->status);
        $this->assertSame($channelCode, $payment->channelCode);

        $this->assertInstanceOf(PaymentResultDto::class, $paymentQuery);
        $this->assertSame(PaymentResultDto::STATUS_PLACEHOLDER, $paymentQuery->status);
        $this->assertSame($channelCode, $paymentQuery->channelCode);

        $this->assertInstanceOf(RefundResultDto::class, $refund);
        $this->assertSame(RefundResultDto::STATUS_PLACEHOLDER, $refund->status);
        $this->assertSame($channelCode, $refund->channelCode);

        $this->assertInstanceOf(RefundResultDto::class, $refundQuery);
        $this->assertSame(RefundResultDto::STATUS_PLACEHOLDER, $refundQuery->status);
        $this->assertSame($channelCode, $refundQuery->channelCode);
    }
}
