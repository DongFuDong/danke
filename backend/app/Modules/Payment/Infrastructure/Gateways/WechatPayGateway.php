<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Gateways;

use App\Modules\Payment\Domain\DTO\PaymentQueryDto;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;
use App\Modules\Payment\Domain\Gateways\PaymentGateway;

class WechatPayGateway implements PaymentGateway
{
    public function channelCode(): string
    {
        return 'wechat_pay';
    }

    public function createPayment(PaymentRequestDto $request): PaymentResultDto
    {
        return new PaymentResultDto(
            successful: false,
            status: PaymentResultDto::STATUS_PLACEHOLDER,
            channelCode: $this->channelCode(),
            paymentOrderNo: $request->paymentOrderNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            amount: $request->amount,
            message: 'WechatPayGateway is a placeholder. No real channel call was made.',
        );
    }

    public function queryPayment(PaymentQueryDto $request): PaymentResultDto
    {
        return new PaymentResultDto(
            successful: false,
            status: PaymentResultDto::STATUS_PLACEHOLDER,
            channelCode: $this->channelCode(),
            paymentOrderNo: $request->paymentOrderNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelTradeNo: $request->channelTradeNo,
            message: 'WechatPayGateway is a placeholder. No real channel query was made.',
        );
    }

    public function refund(RefundRequestDto $request): RefundResultDto
    {
        return new RefundResultDto(
            successful: false,
            status: RefundResultDto::STATUS_PLACEHOLDER,
            channelCode: $this->channelCode(),
            refundNo: $request->refundNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            amount: $request->amount,
            message: 'WechatPayGateway is a placeholder. No real refund call was made.',
        );
    }

    public function queryRefund(RefundQueryDto $request): RefundResultDto
    {
        return new RefundResultDto(
            successful: false,
            status: RefundResultDto::STATUS_PLACEHOLDER,
            channelCode: $this->channelCode(),
            refundNo: $request->refundNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelRefundNo: $request->channelRefundNo,
            message: 'WechatPayGateway is a placeholder. No real refund query was made.',
        );
    }
}
