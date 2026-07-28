<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Gateways;

use App\Modules\Payment\Domain\DTO\PaymentQueryDto;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;
use App\Modules\Payment\Domain\DTO\WriteOffRequestDto;
use App\Modules\Payment\Domain\DTO\WriteOffResultDto;
use App\Modules\Payment\Domain\Gateways\PaymentGateway;
use App\Modules\Payment\Domain\Gateways\WriteOffChannelGateway;

class FakePaymentGateway implements PaymentGateway, WriteOffChannelGateway
{
    public function channelCode(): string
    {
        return 'fake_payment';
    }

    public function createPayment(PaymentRequestDto $request): PaymentResultDto
    {
        return new PaymentResultDto(
            successful: true,
            status: PaymentResultDto::STATUS_PENDING,
            channelCode: $this->channelCode(),
            paymentOrderNo: $request->paymentOrderNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelTradeNo: sprintf('fake-pay-%s', $request->outTradeNo),
            amount: $request->amount,
            message: 'Fake payment created.',
            rawPayload: [
                'mode' => 'fake',
                'scene' => $request->scene,
                'pay_params' => [
                    'gateway' => $this->channelCode(),
                    'payment_order_no' => $request->paymentOrderNo,
                    'transaction_no' => $request->transactionNo,
                    'out_trade_no' => $request->outTradeNo,
                    'amount' => $request->amount,
                    'currency' => $request->currency,
                    'nonce_str' => md5($request->paymentOrderNo),
                ],
            ],
        );
    }

    public function queryPayment(PaymentQueryDto $request): PaymentResultDto
    {
        return new PaymentResultDto(
            successful: true,
            status: PaymentResultDto::STATUS_SUCCEEDED,
            channelCode: $this->channelCode(),
            paymentOrderNo: $request->paymentOrderNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelTradeNo: $request->channelTradeNo ?? sprintf('fake-pay-%s', $request->outTradeNo ?? 'unknown'),
            message: 'Fake payment queried.',
            rawPayload: [
                'mode' => 'fake',
            ],
        );
    }

    public function refund(RefundRequestDto $request): RefundResultDto
    {
        return new RefundResultDto(
            successful: true,
            status: RefundResultDto::STATUS_SUCCEEDED,
            channelCode: $this->channelCode(),
            refundNo: $request->refundNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelRefundNo: sprintf('fake-refund-%s', $request->refundNo),
            amount: $request->amount,
            message: 'Fake refund executed.',
            rawPayload: [
                'mode' => 'fake',
                'reason' => $request->reason,
            ],
        );
    }

    public function queryRefund(RefundQueryDto $request): RefundResultDto
    {
        return new RefundResultDto(
            successful: true,
            status: RefundResultDto::STATUS_SUCCEEDED,
            channelCode: $this->channelCode(),
            refundNo: $request->refundNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelRefundNo: $request->channelRefundNo ?? sprintf('fake-refund-%s', $request->refundNo),
            message: 'Fake refund queried.',
            rawPayload: [
                'mode' => 'fake',
            ],
        );
    }

    public function verify(WriteOffRequestDto $request): WriteOffResultDto
    {
        return new WriteOffResultDto(
            successful: true,
            status: WriteOffResultDto::STATUS_VERIFIED,
            channelCode: $this->channelCode(),
            businessNo: $request->businessNo,
            assetCode: $request->assetCode,
            message: 'Fake write-off verify passed.',
            rawPayload: [
                'mode' => 'fake',
            ],
        );
    }

    public function reserve(WriteOffRequestDto $request): WriteOffResultDto
    {
        return new WriteOffResultDto(
            successful: true,
            status: WriteOffResultDto::STATUS_RESERVED,
            channelCode: $this->channelCode(),
            businessNo: $request->businessNo,
            assetCode: $request->assetCode,
            message: 'Fake write-off reserved.',
            rawPayload: [
                'mode' => 'fake',
                'reservation_token' => sprintf('fake-reserve-%s', $request->businessNo),
            ],
        );
    }

    public function consume(WriteOffRequestDto $request): WriteOffResultDto
    {
        return new WriteOffResultDto(
            successful: true,
            status: WriteOffResultDto::STATUS_CONSUMED,
            channelCode: $this->channelCode(),
            businessNo: $request->businessNo,
            assetCode: $request->assetCode,
            message: 'Fake write-off consumed.',
            rawPayload: [
                'mode' => 'fake',
            ],
        );
    }

    public function reverse(WriteOffRequestDto $request): WriteOffResultDto
    {
        return new WriteOffResultDto(
            successful: true,
            status: WriteOffResultDto::STATUS_REVERSED,
            channelCode: $this->channelCode(),
            businessNo: $request->businessNo,
            assetCode: $request->assetCode,
            message: 'Fake write-off reversed.',
            rawPayload: [
                'mode' => 'fake',
            ],
        );
    }
}
