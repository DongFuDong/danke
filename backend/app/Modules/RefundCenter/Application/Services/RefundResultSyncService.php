<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\DTO\OfflineRefundCompletionDto;
use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\DTO\RefundReplayDto;
use App\Modules\RefundCenter\Domain\DTO\RefundReviewDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;

class RefundResultSyncService
{
    public function __construct(
        private readonly RefundOrderService $refundOrderService,
        private readonly RefundReviewService $refundReviewService,
        private readonly RefundExecutionService $refundExecutionService,
        private readonly IdempotencyService $idempotencyService,
    ) {
    }

    public function requestRefund(\App\Modules\RefundCenter\Domain\DTO\RefundApplicationDto $dto): RefundOrder
    {
        return $this->refundOrderService->requestRefund($dto);
    }

    public function approveRefund(RefundOrder $order, RefundReviewDto $dto): RefundOrder
    {
        return $this->refundReviewService->review($order, $dto);
    }

    public function startRefundExecution(RefundOrder $order, RefundExecutionDto $dto): RefundChannelRecord
    {
        return $this->refundExecutionService->startRefundExecution($order, $dto);
    }

    public function handleRefundSucceeded(RefundOrder $order, RefundChannelRecord $record): array
    {
        $execution = $this->idempotencyService->execute(
            IdempotencyRequestDto::fromPayload(
                idempotencyKey: 'refund-succeeded:' . $order->refundNo,
                scope: 'refund_result_sync',
                payload: [
                    'refund_no' => $order->refundNo,
                    'channel_record_no' => $record->channelRecordNo,
                    'status' => $record->status,
                ],
                actorType: 'callback',
                businessType: 'refund_succeeded',
                lockSeconds: 30,
            ),
            fn () => new IdempotencyResponseDto(
                responseCode: 0,
                responseBody: [
                    'refund' => $this->refundExecutionService->handleRefundSucceeded($order, $record)->refundNo,
                    'status' => 'applied',
                ],
            ),
        );

        return [
            'status' => $execution->status,
            'was_executed' => $execution->wasExecuted,
            'was_replayed' => $execution->wasReplayed,
            'response_body' => $execution->responseBody,
        ];
    }

    public function handleRefundFailed(RefundOrder $order, string $reason): array
    {
        $execution = $this->idempotencyService->execute(
            IdempotencyRequestDto::fromPayload(
                idempotencyKey: 'refund-failed:' . $order->refundNo,
                scope: 'refund_result_sync',
                payload: [
                    'refund_no' => $order->refundNo,
                    'reason' => $reason,
                ],
                actorType: 'callback',
                businessType: 'refund_failed',
                lockSeconds: 30,
            ),
            fn () => new IdempotencyResponseDto(
                responseCode: 0,
                responseBody: [
                    'refund' => $this->refundExecutionService->handleRefundFailed($order, $reason)->refundNo,
                    'status' => 'applied',
                ],
            ),
        );

        return [
            'status' => $execution->status,
            'was_executed' => $execution->wasExecuted,
            'was_replayed' => $execution->wasReplayed,
            'response_body' => $execution->responseBody,
        ];
    }

    public function markManualSucceeded(RefundOrder $order, OfflineRefundCompletionDto $dto): RefundOrder
    {
        return $this->refundExecutionService->markManualSucceeded($order, $dto);
    }

    /**
     * @return array<string, mixed>
     */
    public function replayRefundSucceeded(RefundOrder $order, RefundReplayDto $dto): array
    {
        return $this->refundExecutionService->replayRefundSucceeded($order, $dto);
    }
}
