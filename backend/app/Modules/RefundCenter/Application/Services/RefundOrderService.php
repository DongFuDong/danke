<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\Billing\Domain\Contracts\RefundAmountCalculatorInterface;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\RefundCenter\Domain\DTO\RefundApplicationDto;
use App\Modules\RefundCenter\Domain\Entities\RefundItem;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundOperationType;
use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use App\Modules\RefundCenter\Domain\Events\RefundRequested;
use App\Modules\RefundCenter\Domain\Exceptions\RefundAmountExceededException;
use App\Modules\RefundCenter\Repository\RefundOrderRepositoryInterface;
use DateTimeImmutable;

class RefundOrderService
{
    public function __construct(
        private readonly RefundAmountCalculatorInterface $amountCalculator,
        private readonly RefundPolicyService $policyService,
        private readonly RefundOperationLogService $operationLogService,
        private readonly RefundEventPublisher $eventPublisher,
        private readonly ?RefundOrderRepositoryInterface $refundOrderRepository = null,
    ) {
    }

    public function requestRefund(RefundApplicationDto $dto): RefundOrder
    {
        $existing = $this->refundOrderRepository?->findByRefundNo($dto->refundNo);
        if ($existing !== null) {
            return $existing;
        }

        $calculation = $this->amountCalculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: $dto->businessOrderNo,
            requestedAmount: $dto->requestedAmount,
            paidAmount: (string) ($dto->metadata['paid_amount'] ?? $dto->requestedAmount),
            alreadyRefundedAmount: (string) ($dto->metadata['already_refunded_amount'] ?? '0.00'),
            items: array_map(
                static fn ($item): array => [
                    'item_no' => $item->itemNo,
                    'item_type' => $item->itemType,
                    'requested_amount' => $item->requestedAmount,
                    'quantity' => $item->quantity,
                ],
                $dto->items,
            ),
            metadata: $dto->metadata,
        ));

        if ($calculation->exceedsLimit) {
            throw new RefundAmountExceededException('Requested refund exceeds max refundable amount.');
        }

        $policy = $this->policyService->evaluate($dto);
        $status = $policy['requires_review'] ? RefundStatus::PENDING_REVIEW : RefundStatus::APPROVED;

        $order = new RefundOrder(
            id: null,
            refundNo: $dto->refundNo,
            businessOrderNo: $dto->businessOrderNo,
            businessType: $dto->businessType,
            status: $status,
            channelType: $dto->channelType,
            requestedAmount: $dto->requestedAmount,
            approvedAmount: $status === RefundStatus::APPROVED ? $calculation->approvedAmount : '0.00',
            succeededAmount: '0.00',
            currency: $dto->currency,
            items: array_map(
                static fn ($item): RefundItem => new RefundItem(
                    id: null,
                    refundNo: $dto->refundNo,
                    itemNo: $item->itemNo,
                    itemType: $item->itemType,
                    requestedAmount: $item->requestedAmount,
                    quantity: $item->quantity,
                    metadata: $item->metadata,
                ),
                $dto->items,
            ),
            reason: $dto->reason,
            createdAt: new DateTimeImmutable(),
            metadata: $dto->metadata + ['policy' => $policy, 'calculation' => $calculation->metadata],
        );

        $this->operationLogService->log(
            refundNo: $dto->refundNo,
            operationType: RefundOperationType::REQUEST,
            operatorType: $dto->applicantType ?? 'merchant',
            operatorId: $dto->applicantId,
            remark: $dto->reason,
            payload: [
                'requested_amount' => $dto->requestedAmount,
                'approved_amount' => $calculation->approvedAmount,
            ],
        );

        $this->eventPublisher->publishRequested(new RefundRequested(
            refundNo: $dto->refundNo,
            businessOrderNo: $dto->businessOrderNo,
            businessType: $dto->businessType,
            requestedAmount: $dto->requestedAmount,
            context: ['channel_type' => $dto->channelType->value],
        ));

        return $this->refundOrderRepository?->save($order) ?? $order;
    }
}
