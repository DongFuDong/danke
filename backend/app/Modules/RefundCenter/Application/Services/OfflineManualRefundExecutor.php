<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Contracts\RefundChannelExecutorInterface;
use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use DateTimeImmutable;

class OfflineManualRefundExecutor implements RefundChannelExecutorInterface
{
    public function channelType(): RefundChannelType
    {
        return RefundChannelType::OFFLINE_MANUAL;
    }

    public function execute(RefundOrder $refundOrder, RefundExecutionDto $dto): RefundChannelRecord
    {
        return new RefundChannelRecord(
            id: null,
            channelRecordNo: 'RCR-' . $refundOrder->refundNo . '-OFFLINE',
            refundNo: $refundOrder->refundNo,
            channelType: $this->channelType(),
            status: 'manual_processing',
            requestedAmount: $refundOrder->approvedAmount,
            confirmedAmount: '0.00',
            idempotencyKey: $refundOrder->refundNo . ':offline',
            requestPayload: $dto->metadata + ['mode' => 'offline_manual'],
            responsePayload: ['status' => 'placeholder'],
            executedAt: new DateTimeImmutable(),
        );
    }
}
