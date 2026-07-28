<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Contracts\RefundChannelExecutorInterface;
use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use DateTimeImmutable;

class BalanceRefundExecutor implements RefundChannelExecutorInterface
{
    public function channelType(): RefundChannelType
    {
        return RefundChannelType::BALANCE;
    }

    public function execute(RefundOrder $refundOrder, RefundExecutionDto $dto): RefundChannelRecord
    {
        return new RefundChannelRecord(
            id: null,
            channelRecordNo: 'RCR-' . $refundOrder->refundNo . '-BALANCE',
            refundNo: $refundOrder->refundNo,
            channelType: $this->channelType(),
            status: 'processing',
            requestedAmount: $refundOrder->approvedAmount,
            confirmedAmount: '0.00',
            idempotencyKey: $refundOrder->refundNo . ':balance',
            requestPayload: $dto->metadata,
            responsePayload: ['status' => 'placeholder'],
            executedAt: new DateTimeImmutable(),
        );
    }
}
