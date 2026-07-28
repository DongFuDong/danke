<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\Settlement\Domain\Contracts\RefundReleasePrecheckInterface;
use App\Modules\Settlement\Domain\DTO\RefundReleasePrecheckRequestDto;
use App\Modules\RefundCenter\Domain\Contracts\RefundChannelExecutorInterface;
use App\Modules\RefundCenter\Domain\DTO\OfflineRefundCompletionDto;
use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\DTO\RefundReplayDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use App\Modules\RefundCenter\Domain\Enums\RefundOperationType;
use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use App\Modules\RefundCenter\Domain\Events\RefundFailed;
use App\Modules\RefundCenter\Domain\Events\RefundSucceeded;
use App\Modules\RefundCenter\Domain\Exceptions\RefundExecutionNotAllowedException;
use App\Modules\RefundCenter\Domain\Exceptions\RefundReplayNotAllowedException;
use App\Modules\RefundCenter\Domain\StateMachines\RefundStateMachine;
use App\Modules\RefundCenter\Repository\RefundChannelRecordRepositoryInterface;
use App\Modules\RefundCenter\Repository\RefundOrderRepositoryInterface;
use DateTimeImmutable;

class RefundExecutionService
{
    /**
     * @param list<RefundChannelExecutorInterface>|null $executors
     */
    public function __construct(
        private readonly RefundStateMachine $stateMachine,
        private readonly RefundOperationLogService $operationLogService,
        private readonly RefundEventPublisher $eventPublisher,
        private readonly RefundReleasePrecheckInterface $refundReleasePrecheck,
        private readonly ?RefundOrderRepositoryInterface $refundOrderRepository = null,
        private readonly ?RefundChannelRecordRepositoryInterface $channelRecordRepository = null,
        private readonly ?array $executors = null,
    ) {
    }

    public function startRefundExecution(RefundOrder $order, RefundExecutionDto $dto): RefundChannelRecord
    {
        if ($order->status === RefundStatus::REJECTED) {
            throw new RefundExecutionNotAllowedException('Rejected refunds cannot be executed.');
        }

        $existingRecord = $this->channelRecordRepository?->findByRefundNo($order->refundNo);
        if ($existingRecord !== null) {
            throw new RefundExecutionNotAllowedException('Refund channel execution already exists. Replay RefundSucceeded instead of repeating channel refund.');
        }

        $this->stateMachine->assertCanTransition($order->status->value, RefundStatus::PROCESSING->value);

        $precheck = $this->refundReleasePrecheck->inspect(new RefundReleasePrecheckRequestDto(
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            storeId: isset($order->metadata['store_id']) ? (int) $order->metadata['store_id'] : null,
            franchiseeId: isset($order->metadata['franchisee_id']) ? (int) $order->metadata['franchisee_id'] : null,
            refundAmount: $order->approvedAmount,
            settled: (bool) ($order->metadata['settled'] ?? false),
            metadata: $order->metadata ?? [],
        ));

        if (! $precheck->allowed) {
            throw new RefundExecutionNotAllowedException('Settlement precheck blocked refund execution.');
        }

        $record = $this->executorFor($dto->channelType)->execute($order, $dto);

        $this->operationLogService->log(
            refundNo: $order->refundNo,
            operationType: RefundOperationType::EXECUTE,
            operatorType: 'system',
            operatorId: $dto->operatorId,
            remark: $dto->operatorRemark,
            payload: [
                'channel_type' => $dto->channelType->value,
                'channel_record_no' => $record->channelRecordNo,
            ],
        );

        $this->channelRecordRepository?->save($record);

        return $record;
    }

    public function handleRefundSucceeded(RefundOrder $order, RefundChannelRecord $record): RefundOrder
    {
        $targetStatus = $order->succeededAmount !== '0.00'
            ? RefundStatus::PARTIALLY_SUCCEEDED
            : RefundStatus::SUCCEEDED;

        if ($record->confirmedAmount === '0.00') {
            $targetStatus = RefundStatus::SUCCEEDED;
        }

        $updated = new RefundOrder(
            id: $order->id,
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            businessType: $order->businessType,
            status: $targetStatus,
            channelType: $order->channelType,
            requestedAmount: $order->requestedAmount,
            approvedAmount: $order->approvedAmount,
            succeededAmount: $record->confirmedAmount !== '0.00' ? $record->confirmedAmount : $order->approvedAmount,
            currency: $order->currency,
            items: $order->items,
            reason: $order->reason,
            rejectionReason: $order->rejectionReason,
            needsManualCompensation: false,
            createdAt: $order->createdAt,
            reviewedAt: $order->reviewedAt,
            executedAt: new DateTimeImmutable(),
            closedAt: $order->closedAt,
            metadata: $order->metadata,
        );

        $this->eventPublisher->publishSucceeded(new RefundSucceeded(
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            businessType: $order->businessType,
            refundAmount: $updated->succeededAmount,
            channelRecordNo: $record->channelRecordNo,
            context: ['channel_type' => $record->channelType->value],
        ));

        return $this->refundOrderRepository?->save($updated) ?? $updated;
    }

    public function handleRefundFailed(RefundOrder $order, string $reason): RefundOrder
    {
        $updated = new RefundOrder(
            id: $order->id,
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            businessType: $order->businessType,
            status: RefundStatus::FAILED,
            channelType: $order->channelType,
            requestedAmount: $order->requestedAmount,
            approvedAmount: $order->approvedAmount,
            succeededAmount: $order->succeededAmount,
            currency: $order->currency,
            items: $order->items,
            reason: $order->reason,
            rejectionReason: $order->rejectionReason,
            needsManualCompensation: true,
            createdAt: $order->createdAt,
            reviewedAt: $order->reviewedAt,
            executedAt: $order->executedAt,
            closedAt: $order->closedAt,
            metadata: $order->metadata,
        );

        $this->eventPublisher->publishFailed(new RefundFailed(
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            businessType: $order->businessType,
            reason: $reason,
        ));

        return $this->refundOrderRepository?->save($updated) ?? $updated;
    }

    public function markManualSucceeded(RefundOrder $order, OfflineRefundCompletionDto $dto): RefundOrder
    {
        $updated = new RefundOrder(
            id: $order->id,
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            businessType: $order->businessType,
            status: RefundStatus::SUCCEEDED,
            channelType: $order->channelType,
            requestedAmount: $order->requestedAmount,
            approvedAmount: $order->approvedAmount,
            succeededAmount: $order->approvedAmount,
            currency: $order->currency,
            items: $order->items,
            reason: $order->reason,
            rejectionReason: $order->rejectionReason,
            needsManualCompensation: false,
            createdAt: $order->createdAt,
            reviewedAt: $order->reviewedAt,
            executedAt: new DateTimeImmutable(),
            closedAt: $order->closedAt,
            metadata: ($order->metadata ?? []) + ['offline_voucher_no' => $dto->offlineVoucherNo],
        );

        $this->operationLogService->log(
            refundNo: $order->refundNo,
            operationType: RefundOperationType::MANUAL_SUCCEEDED,
            operatorType: 'admin',
            operatorId: $dto->operatorId,
            remark: $dto->remark,
            payload: ['offline_voucher_no' => $dto->offlineVoucherNo],
        );

        return $this->refundOrderRepository?->save($updated) ?? $updated;
    }

    /**
     * @return array<string, mixed>
     */
    public function replayRefundSucceeded(RefundOrder $order, RefundReplayDto $dto): array
    {
        if (! in_array($order->status, [RefundStatus::SUCCEEDED, RefundStatus::PARTIALLY_SUCCEEDED], true)) {
            throw new RefundReplayNotAllowedException('Only locally succeeded refunds can replay RefundSucceeded.');
        }

        $this->eventPublisher->publishSucceeded(new RefundSucceeded(
            refundNo: $order->refundNo,
            businessOrderNo: $dto->businessOrderNo ?? $order->businessOrderNo,
            businessType: $dto->businessType ?? $order->businessType,
            refundAmount: $order->succeededAmount,
            context: $dto->metadata + ['replayed' => true],
        ));

        $this->operationLogService->log(
            refundNo: $order->refundNo,
            operationType: RefundOperationType::REPLAY,
            operatorType: 'system',
            remark: 'Replay RefundSucceeded',
            payload: $dto->metadata,
        );

        return [
            'service' => self::class,
            'action' => 'replay_refund_succeeded',
            'refund_no' => $order->refundNo,
            'business_order_no' => $order->businessOrderNo,
            'status' => 'replayed',
        ];
    }

    private function executorFor(RefundChannelType $channelType): RefundChannelExecutorInterface
    {
        foreach ($this->executors() as $executor) {
            if ($executor->channelType() === $channelType) {
                return $executor;
            }
        }

        throw new RefundExecutionNotAllowedException(sprintf(
            'Refund executor for channel type "%s" is not configured.',
            $channelType->value,
        ));
    }

    /**
     * @return list<RefundChannelExecutorInterface>
     */
    private function executors(): array
    {
        return $this->executors ?? [
            new OriginalRefundExecutor(),
            new BalanceRefundExecutor(),
            new MixedRefundExecutor(),
            new OfflineManualRefundExecutor(),
        ];
    }
}
