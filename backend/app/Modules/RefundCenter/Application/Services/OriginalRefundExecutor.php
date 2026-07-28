<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Contracts\RefundChannelExecutorInterface;
use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use App\Modules\RefundCenter\Domain\Exceptions\RefundExecutionNotAllowedException;
use DateTimeImmutable;

class OriginalRefundExecutor implements RefundChannelExecutorInterface
{
    public function channelType(): RefundChannelType
    {
        return RefundChannelType::ORIGINAL_PAYMENT;
    }

    public function execute(RefundOrder $refundOrder, RefundExecutionDto $dto): RefundChannelRecord
    {
        if (($dto->metadata['contains_writeoff_reverse'] ?? false) === true) {
            throw new RefundExecutionNotAllowedException('Write-off reverse must not be executed through refund_transactions.');
        }

        return new RefundChannelRecord(
            id: null,
            channelRecordNo: 'RCR-' . $refundOrder->refundNo . '-ORIGINAL',
            refundNo: $refundOrder->refundNo,
            channelType: $this->channelType(),
            status: 'processing',
            requestedAmount: $refundOrder->approvedAmount,
            confirmedAmount: '0.00',
            paymentRefundNo: $dto->paymentRefundNo,
            paymentOrderNo: $dto->paymentOrderNo,
            idempotencyKey: $refundOrder->refundNo . ':original',
            requestPayload: $dto->metadata,
            responsePayload: ['status' => 'placeholder'],
            executedAt: new DateTimeImmutable(),
        );
    }
}
