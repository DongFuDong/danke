<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\DTO\RefundReviewDto;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundOperationType;
use App\Modules\RefundCenter\Domain\Enums\RefundReviewDecision;
use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use App\Modules\RefundCenter\Domain\Events\RefundApproved;
use App\Modules\RefundCenter\Domain\Events\RefundRejected;
use App\Modules\RefundCenter\Domain\Exceptions\RefundCenterException;
use App\Modules\RefundCenter\Domain\StateMachines\RefundStateMachine;
use App\Modules\RefundCenter\Repository\RefundOrderRepositoryInterface;
use DateTimeImmutable;

class RefundReviewService
{
    public function __construct(
        private readonly RefundStateMachine $stateMachine,
        private readonly RefundOperationLogService $operationLogService,
        private readonly RefundEventPublisher $eventPublisher,
        private readonly ?RefundOrderRepositoryInterface $refundOrderRepository = null,
    ) {
    }

    public function review(RefundOrder $order, RefundReviewDto $dto): RefundOrder
    {
        $targetStatus = $dto->decision === RefundReviewDecision::APPROVE
            ? RefundStatus::APPROVED
            : RefundStatus::REJECTED;

        $this->stateMachine->assertCanTransition($order->status->value, $targetStatus->value);

        $reviewed = new RefundOrder(
            id: $order->id,
            refundNo: $order->refundNo,
            businessOrderNo: $order->businessOrderNo,
            businessType: $order->businessType,
            status: $targetStatus,
            channelType: $order->channelType,
            requestedAmount: $order->requestedAmount,
            approvedAmount: $dto->approvedAmount ?? $order->requestedAmount,
            succeededAmount: $order->succeededAmount,
            currency: $order->currency,
            items: $order->items,
            reason: $order->reason,
            rejectionReason: $dto->decision === RefundReviewDecision::REJECT ? $dto->remark : null,
            needsManualCompensation: $order->needsManualCompensation,
            createdAt: $order->createdAt,
            reviewedAt: new DateTimeImmutable(),
            executedAt: $order->executedAt,
            closedAt: $order->closedAt,
            metadata: $order->metadata,
        );

        $this->operationLogService->log(
            refundNo: $order->refundNo,
            operationType: RefundOperationType::REVIEW,
            operatorType: $dto->reviewerType ?? 'admin',
            operatorId: $dto->reviewerId,
            remark: $dto->remark,
            payload: [
                'decision' => $dto->decision->value,
                'approved_amount' => $dto->approvedAmount,
            ],
        );

        if ($dto->decision === RefundReviewDecision::APPROVE) {
            $this->eventPublisher->publishApproved(new RefundApproved(
                refundNo: $order->refundNo,
                approvedAmount: $reviewed->approvedAmount,
                context: ['business_order_no' => $order->businessOrderNo],
            ));
        } else {
            $this->eventPublisher->publishRejected(new RefundRejected(
                refundNo: $order->refundNo,
                reason: $dto->remark ?? 'rejected',
                context: ['business_order_no' => $order->businessOrderNo],
            ));
        }

        return $this->refundOrderRepository?->save($reviewed) ?? $reviewed;
    }
}
