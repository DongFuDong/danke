<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Payment\Application\Services;

use App\Modules\Payment\Application\Services\PaymentTransactionService;
use App\Modules\Payment\Application\Services\RefundTransactionService;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use PHPUnit\Framework\TestCase;

class PaymentTransactionServiceTest extends TestCase
{
    public function test_payment_transaction_service_creates_pending_transaction_with_summary_amount(): void
    {
        $service = new PaymentTransactionService();

        $transaction = $service->createPendingTransaction(
            new PaymentRequestDto(
                paymentOrderNo: 'PAY-3001',
                transactionNo: 'TXN-3001',
                outTradeNo: 'OUT-3001',
                amount: '88.00',
            ),
            [
                'order_no' => 'ORDER-3001',
                'channel_code' => 'wechat_pay',
            ]
        );

        $this->assertSame('PAY-3001', $transaction->paymentOrderNo);
        $this->assertSame('88.00', $transaction->summaryAmount->toDecimalString());
        $this->assertSame('pending', strtolower($transaction->status));
    }

    public function test_refund_transaction_service_creates_pending_refund_with_summary_amount(): void
    {
        $service = new RefundTransactionService();

        $transaction = $service->createPendingTransaction(
            new RefundRequestDto(
                refundNo: 'REF-3001',
                transactionNo: 'TXN-3001',
                outTradeNo: 'OUT-3001',
                amount: '18.00',
            ),
            [
                'payment_transaction_no' => 'PTX-PAY-3001',
                'order_no' => 'ORDER-3001',
                'channel_code' => 'wechat_pay',
            ]
        );

        $this->assertSame('REF-3001', $transaction->refundNo);
        $this->assertSame('18.00', $transaction->summaryAmount->toDecimalString());
        $this->assertSame('pending', strtolower($transaction->status));
    }
}
