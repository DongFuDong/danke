<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\ParsedPaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackProcessingResultDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentReconcileRequestDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCompensationStatus;
use App\Modules\PaymentCenter\Domain\Enums\PaymentProcessStage;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Events\PaymentSucceeded;
use App\Modules\PaymentCenter\Domain\Events\RefundSucceeded;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentAmountMismatchException;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentCallbackOutOfOrderException;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentOrderNotFoundException;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentStateException;
use App\Modules\PaymentCenter\Repository\PaymentOrderRepositoryInterface;
use App\Modules\PaymentCenter\Repository\PaymentRefundRepositoryInterface;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;

class PaymentCallbackAppService
{
    public function __construct(
        private readonly PaymentCenterService $paymentCenterService,
        private readonly PaymentCallbackEventPublisher $eventPublisher,
        private readonly PaymentReconcileService $reconcileService,
        private readonly IdempotencyService $idempotencyService,
        private readonly ?PaymentOrderRepositoryInterface $orderRepository = null,
        private readonly ?PaymentRefundRepositoryInterface $refundRepository = null,
    ) {
    }

    public function handle(ParsedPaymentCallbackDto $callback): PaymentCallbackProcessingResultDto
    {
        $validationSteps = [];

        $this->paymentCenterService->verifyCallback($callback->toPaymentCallbackDto());
        $validationSteps[] = 'signature';

        if ($callback->callbackType === PaymentCallbackType::REFUND) {
            $refund = $this->refundRepository?->findByCompositeQuery($this->refundQuery($callback));

            if ($refund === null) {
                throw new PaymentOrderNotFoundException('Refund callback target does not exist.');
            }

            if (! $refund->amount->isEqualTo($callback->settledAmount)) {
                throw new PaymentAmountMismatchException('Refund callback amount does not match refund record.');
            }
            $validationSteps[] = 'amount';

            if ($refund->status === PaymentStatus::REFUNDED) {
                return new PaymentCallbackProcessingResultDto(
                    accepted: true,
                    wasReplayed: true,
                    processStage: PaymentProcessStage::REPLAYED,
                    compensationStatus: PaymentCompensationStatus::REPLAY_PENDING,
                    result: ['message' => 'Refund callback already completed.'],
                    validationSteps: [...$validationSteps, 'order', 'status'],
                    publishedEvents: [],
                    needsReconcile: false,
                    needsManualAction: false,
                );
            }

            if (! $refund->status->canTransitionTo(PaymentStatus::REFUNDED)) {
                throw new PaymentCallbackOutOfOrderException('Refund callback status is out of order.');
            }

            $validationSteps[] = 'order';
            $validationSteps[] = 'status';

            $execution = $this->idempotencyService->execute(
                $this->buildIdempotencyRequest($callback),
                fn () => new IdempotencyResponseDto(
                    responseCode: 0,
                    responseBody: [
                        'published_events' => [
                            $this->eventPublisher->publishRefundSucceeded(new RefundSucceeded(
                                paymentOrderNo: $callback->paymentOrderNo,
                                businessNo: $callback->businessNo,
                                scene: $callback->scene,
                                channel: $callback->channel,
                                refundAmount: $callback->settledAmount,
                                paymentGroupNo: $callback->paymentGroupNo,
                                outTradeNo: $callback->outTradeNo,
                                outRefundNo: $callback->outRefundNo,
                                channelRefundNo: $callback->channelRefundNo,
                                occurredAt: $callback->occurredAt,
                                metadata: $callback->metadata,
                            )),
                        ],
                    ],
                )
            );

            return new PaymentCallbackProcessingResultDto(
                accepted: true,
                wasReplayed: $execution->wasReplayed,
                processStage: PaymentProcessStage::EVENT_PUBLISHED,
                compensationStatus: PaymentCompensationStatus::REPLAY_PENDING,
                result: ['message' => 'Refund callback accepted.'],
                validationSteps: $validationSteps,
                publishedEvents: $execution->responseBody['published_events'] ?? [],
                needsReconcile: false,
                needsManualAction: false,
            );
        }

        $order = $this->orderRepository?->findByCompositeQuery($this->orderQuery($callback));

        if ($order === null) {
            throw new PaymentOrderNotFoundException('Payment callback target order does not exist.');
        }

        if (! $order->requestedAmount->isEqualTo($callback->requestedAmount)) {
            throw new PaymentAmountMismatchException('Payment callback amount does not match order record.');
        }
        $validationSteps[] = 'amount';

        if ($order->status === PaymentStatus::PAID) {
            return new PaymentCallbackProcessingResultDto(
                accepted: true,
                wasReplayed: true,
                processStage: PaymentProcessStage::REPLAYED,
                compensationStatus: PaymentCompensationStatus::REPLAY_PENDING,
                result: ['message' => 'Payment callback already completed.'],
                validationSteps: [...$validationSteps, 'order', 'status'],
                publishedEvents: [],
                needsReconcile: false,
                needsManualAction: false,
            );
        }

        if (! $order->status->canTransitionTo(PaymentStatus::PAID)) {
            throw new PaymentStateException('Payment callback status cannot transition order to paid.');
        }

        $validationSteps[] = 'order';
        $validationSteps[] = 'status';

        $execution = $this->idempotencyService->execute(
            $this->buildIdempotencyRequest($callback),
            fn () => new IdempotencyResponseDto(
                responseCode: 0,
                responseBody: [
                    'published_events' => [
                        $this->eventPublisher->publishPaymentSucceeded(new PaymentSucceeded(
                            paymentOrderNo: $callback->paymentOrderNo,
                            businessNo: $callback->businessNo,
                            scene: $callback->scene,
                            channel: $callback->channel,
                            requestedAmount: $callback->requestedAmount,
                            paidAmount: $callback->settledAmount,
                            paymentGroupNo: $callback->paymentGroupNo,
                            outTradeNo: $callback->outTradeNo,
                            channelTradeNo: $callback->channelTradeNo,
                            transactionNo: $callback->channelTradeNo,
                            occurredAt: $callback->occurredAt,
                            metadata: $callback->metadata,
                        )),
                    ],
                ],
            )
        );

        return new PaymentCallbackProcessingResultDto(
            accepted: true,
            wasReplayed: $execution->wasReplayed,
            processStage: PaymentProcessStage::EVENT_PUBLISHED,
            compensationStatus: PaymentCompensationStatus::REPLAY_PENDING,
            result: ['message' => 'Payment callback accepted.'],
            validationSteps: $validationSteps,
            publishedEvents: $execution->responseBody['published_events'] ?? [],
            needsReconcile: false,
            needsManualAction: false,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function scheduleCompensation(ParsedPaymentCallbackDto $callback, string $reason): array
    {
        return $this->reconcileService->queue(new PaymentReconcileRequestDto(
            channel: $callback->channel,
            paymentOrderNo: $callback->paymentOrderNo,
            outTradeNo: $callback->outTradeNo,
            outRefundNo: $callback->outRefundNo,
            channelTradeNo: $callback->channelTradeNo,
            channelRefundNo: $callback->channelRefundNo,
            manual: false,
            scheduled: true,
            metadata: [
                'reason' => $reason,
                'callback_type' => $callback->callbackType->value,
            ],
        ));
    }

    private function orderQuery(ParsedPaymentCallbackDto $callback): PaymentCompositeQueryDto
    {
        return new PaymentCompositeQueryDto(
            paymentOrderNo: $callback->paymentOrderNo,
            businessNo: $callback->businessNo,
            scene: $callback->scene,
            paymentGroupNo: $callback->paymentGroupNo,
        );
    }

    private function refundQuery(ParsedPaymentCallbackDto $callback): PaymentCompositeQueryDto
    {
        return new PaymentCompositeQueryDto(
            paymentOrderNo: $callback->paymentOrderNo,
            businessNo: $callback->businessNo,
            scene: $callback->scene,
            paymentGroupNo: $callback->outRefundNo ?? $callback->paymentGroupNo,
        );
    }

    private function buildIdempotencyRequest(ParsedPaymentCallbackDto $callback): IdempotencyRequestDto
    {
        $identity = match ($callback->callbackType) {
            PaymentCallbackType::REFUND => sprintf(
                '%s:%s:%s',
                $callback->channel->value,
                $callback->outRefundNo ?? $callback->outTradeNo,
                $callback->channelRefundNo ?? $callback->channelTradeNo ?? $callback->outTradeNo,
            ),
            default => sprintf(
                '%s:%s:%s',
                $callback->channel->value,
                $callback->outTradeNo,
                $callback->channelTradeNo ?? $callback->outTradeNo,
            ),
        };

        return IdempotencyRequestDto::fromPayload(
            idempotencyKey: $identity,
            scope: $callback->callbackType === PaymentCallbackType::REFUND ? 'payment_refund_callback' : 'payment_callback',
            payload: $callback->parsedPayload + [
                'payment_order_no' => $callback->paymentOrderNo,
                'business_no' => $callback->businessNo,
            ],
            actorType: 'callback',
            businessType: 'payment_center_callback',
            lockSeconds: 30,
        );
    }
}
