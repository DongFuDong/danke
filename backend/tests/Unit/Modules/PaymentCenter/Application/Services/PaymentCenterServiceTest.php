<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Application\Services\PaymentCenterService;
use App\Modules\PaymentCenter\Domain\DTO\CreatePaymentOrderDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentStateException;
use App\Shared\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

class PaymentCenterServiceTest extends TestCase
{
    public function test_service_creates_order_marks_paid_and_publishes_event(): void
    {
        $service = new PaymentCenterService();

        $order = $service->createPaymentOrder(new CreatePaymentOrderDto(
            paymentOrderNo: 'PAY-6001',
            businessNo: 'ORDER-6001',
            scene: PaymentScene::ORDER_CREATE,
            amount: Money::fromDecimal('88.00'),
            paymentGroupNo: 'GROUP-6001',
            allowedChannels: [PaymentChannel::WECHAT, PaymentChannel::BALANCE],
        ));

        $this->assertSame(PaymentStatus::PENDING, $order->status);
        $this->assertSame('88.00', $order->requestedAmount->toDecimalString());

        $transaction = $service->createTransaction($order, PaymentChannel::WECHAT);
        $this->assertSame(PaymentChannel::WECHAT, $transaction->channel);
        $this->assertSame('PAY-6001', $transaction->paymentOrderNo);

        $paidOrder = $service->markPaid($order, new PaymentResultDto(
            successful: true,
            paymentOrderNo: 'PAY-6001',
            businessNo: 'ORDER-6001',
            scene: PaymentScene::ORDER_CREATE,
            status: PaymentStatus::PAID,
            channel: PaymentChannel::WECHAT,
            requestedAmount: Money::fromDecimal('88.00'),
            paidAmount: Money::fromDecimal('88.00'),
            transactionNo: 'TXN-6001',
        ));

        $this->assertSame(PaymentStatus::PAID, $paidOrder->status);
        $this->assertSame('88.00', $paidOrder->paidAmount->toDecimalString());

        $event = $service->publishPaymentSucceeded($paidOrder);
        $this->assertSame('payment.succeeded', $event['event']);
        $this->assertSame('GROUP-6001', $event['payment_group_no']);

        $refund = $service->createRefund(
            $paidOrder,
            PaymentScene::BOOKING_CANCEL_REFUND,
            Money::fromDecimal('18.00'),
            'cancel_refund',
        );

        $this->assertInstanceOf(PaymentRefund::class, $refund);
        $this->assertSame(PaymentStatus::REFUNDING, $refund->status);
    }

    public function test_voucher_channels_must_not_be_written_into_payment_transactions_channel(): void
    {
        $service = new PaymentCenterService();
        $order = $service->createPaymentOrder(new CreatePaymentOrderDto(
            paymentOrderNo: 'PAY-6002',
            businessNo: 'ORDER-6002',
            scene: PaymentScene::BUY_CARD,
            amount: Money::fromDecimal('128.00'),
        ));

        $this->expectException(PaymentStateException::class);
        $this->expectExceptionMessage('payment_transactions.channel');

        $service->createTransaction($order, PaymentChannel::MEITUAN_VOUCHER);
    }
}
