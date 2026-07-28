<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Gateways;

use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;
use App\Modules\Payment\Domain\Gateways\RefundGateway;

class FakeRefundGateway implements RefundGateway
{
    public function __construct(
        private readonly bool $shouldFail = false,
        private readonly string $failureMessage = 'Fake refund failed.',
    ) {
    }

    public function gatewayCode(): string
    {
        return 'fake_refund';
    }

    public function requestRefund(RefundRequestDto $request): RefundResultDto
    {
        if ($this->shouldFail) {
            return new RefundResultDto(
                successful: false,
                status: RefundResultDto::STATUS_FAILED,
                channelCode: $this->gatewayCode(),
                refundNo: $request->refundNo,
                transactionNo: $request->transactionNo,
                outTradeNo: $request->outTradeNo,
                amount: $request->amount,
                message: $this->failureMessage,
                rawPayload: [
                    'mode' => 'fake',
                    'scene' => 'refund_request',
                ],
            );
        }

        return new RefundResultDto(
            successful: true,
            status: RefundResultDto::STATUS_PENDING,
            channelCode: $this->gatewayCode(),
            refundNo: $request->refundNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelRefundNo: sprintf('fake-refund-%s', $request->refundNo),
            amount: $request->amount,
            message: 'Fake refund requested.',
            rawPayload: [
                'mode' => 'fake',
                'scene' => 'refund_request',
            ],
        );
    }

    public function queryRefund(RefundQueryDto $request): RefundResultDto
    {
        return new RefundResultDto(
            successful: true,
            status: RefundResultDto::STATUS_SUCCEEDED,
            channelCode: $this->gatewayCode(),
            refundNo: $request->refundNo,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            channelRefundNo: $request->channelRefundNo ?? sprintf('fake-refund-%s', $request->refundNo),
            message: 'Fake refund queried.',
            rawPayload: [
                'mode' => 'fake',
                'scene' => 'refund_query',
            ],
        );
    }
}
