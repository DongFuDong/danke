<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderRepository;
use App\Modules\Payment\Domain\Contracts\PaymentCallbackLogRepository;
use App\Modules\Payment\Domain\Contracts\PaymentTransactionRepository;
use App\Modules\Payment\Domain\Contracts\RefundTransactionRepository;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\Entities\RefundTransaction;
use App\Modules\Payment\Domain\Gateways\RefundGateway;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RefundManagementService
{
    public function __construct(
        private readonly EloquentOrderRepository $orderRepository,
        private readonly OrderApplicationService $orderApplicationService,
        private readonly PaymentTransactionRepository $paymentTransactionRepository,
        private readonly RefundTransactionRepository $refundTransactionRepository,
        private readonly RefundTransactionService $refundTransactionService,
        private readonly PaymentCallbackLogRepository $paymentCallbackLogRepository,
        private readonly RefundGateway $refundGateway,
        private readonly WechatCallbackSignatureService $signatureService,
        private readonly IdempotencyService $idempotencyService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createRefund(string $orderNo, array $payload): array
    {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            throw new ApiException(
                errorCode: 140404,
                message: 'order not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'order_not_found', 'order_no' => $orderNo],
            );
        }

        if (! in_array($order->status, [
            OrderStatus::PAID->value,
            OrderStatus::WAIT_USE->value,
            OrderStatus::IN_USE->value,
            OrderStatus::WAIT_FINAL_PAYMENT->value,
            OrderStatus::COMPLETING->value,
            OrderStatus::COMPLETED->value,
            OrderStatus::REFUNDING->value,
        ], true)) {
            throw new ApiException(
                errorCode: 150450,
                message: 'order is not refundable',
                status: Response::HTTP_CONFLICT,
                data: ['reason' => 'order_not_refundable', 'order_status' => $order->status],
            );
        }

        $paymentTransaction = $this->paymentTransactionRepository->findLatestByOrderNo($orderNo);

        if ($paymentTransaction === null) {
            throw new ApiException(
                errorCode: 150451,
                message: 'payment transaction not found for refund',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'payment_transaction_not_found'],
            );
        }

        $refundAmount = Money::fromDecimal((string) $payload['amount']);
        $maxAmount = $paymentTransaction->confirmedAmount->minor > 0
            ? $paymentTransaction->confirmedAmount
            : $paymentTransaction->requestedAmount;

        if ($refundAmount->minor > $maxAmount->minor) {
            throw new ApiException(
                errorCode: 150452,
                message: 'refund amount exceeds paid amount',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'refund_amount_exceeded',
                    'max_amount' => $maxAmount->toDecimalString(),
                    'requested_amount' => $refundAmount->toDecimalString(),
                ],
            );
        }

        $idempotencyKey = isset($payload['idempotency_key']) && is_string($payload['idempotency_key']) && $payload['idempotency_key'] !== ''
            ? $payload['idempotency_key']
            : sprintf('order-refund:%s:%s', $orderNo, $refundAmount->toDecimalString());

        $execution = $this->idempotencyService->execute(
            IdempotencyRequestDto::fromPayload(
                idempotencyKey: $idempotencyKey,
                scope: 'order_refund',
                payload: $payload + ['order_no' => $orderNo],
                actorType: 'admin',
                businessType: 'order_refund',
                businessId: $order->id,
                lockSeconds: 60,
            ),
            function () use ($orderNo, $paymentTransaction, $payload, $idempotencyKey): IdempotencyResponseDto {
                $refundNo = 'RFD-' . (string) Str::ulid();
                $refundTransactionNo = 'RTX-' . (string) Str::ulid();

                $request = new RefundRequestDto(
                    refundNo: $refundNo,
                    transactionNo: $paymentTransaction->transactionNo ?? $paymentTransaction->paymentTransactionNo,
                    outTradeNo: $paymentTransaction->outTradeNo ?? $paymentTransaction->paymentOrderNo,
                    amount: (string) $payload['amount'],
                    reason: isset($payload['reason']) ? (string) $payload['reason'] : null,
                    callbackUrl: (string) ($payload['callback_url'] ?? '/api/callback/wechat/refund'),
                    channelTradeNo: $paymentTransaction->channelTradeNo,
                    metadata: [
                        'order_no' => $orderNo,
                        'payment_order_no' => $paymentTransaction->paymentOrderNo,
                    ] + (is_array($payload['metadata'] ?? null) ? $payload['metadata'] : []),
                );

                $this->orderApplicationService->requestRefund($orderNo, [
                    'occurred_at' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
                    'refund_no' => $refundNo,
                    'refund_transaction_no' => $refundTransactionNo,
                ]);

                $pending = $this->refundTransactionService->createPendingTransaction(
                    $request,
                    [
                        'refund_transaction_no' => $refundTransactionNo,
                        'payment_order_no' => $paymentTransaction->paymentOrderNo,
                        'business_type' => 'order',
                        'business_no' => $orderNo,
                        'payment_transaction_no' => $paymentTransaction->paymentTransactionNo,
                        'order_no' => $orderNo,
                        'channel_code' => 'wechat',
                        'idempotency_key' => $idempotencyKey,
                    ],
                );

                $gatewayResult = $this->refundGateway->requestRefund($request);
                $saved = $this->refundTransactionRepository->save(
                    $this->refundTransactionService->syncGatewayResult($pending, $gatewayResult),
                );

                return new IdempotencyResponseDto(
                    responseCode: Response::HTTP_CREATED,
                    responseBody: [
                        'order_no' => $orderNo,
                        'refund_transaction' => $this->buildRefundPayload($saved),
                    ],
                );
            },
        );

        if (! is_array($execution->responseBody)) {
            throw new ApiException(
                errorCode: 150500,
                message: 'refund response invalid',
                status: Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        return $execution->responseBody + [
            'status' => $execution->wasReplayed ? 'replayed' : 'created',
            'replayed' => $execution->wasReplayed,
            'idempotency_key' => $idempotencyKey,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers
     * @return array<string, mixed>
     */
    public function handleWechatRefundCallback(array $payload, array $headers = []): array
    {
        $receivedAt = new DateTimeImmutable();
        $callbackIdentity = $this->buildCallbackIdentity($payload);
        $signatureVerified = $this->signatureService->verify($payload);
        $refundTransaction = $this->resolveRefundTransaction($payload);

        if (! $signatureVerified) {
            $this->logCallback($callbackIdentity, $payload, $headers, 'REJECTED', false, $receivedAt, $refundTransaction, [
                'reason' => 'invalid_signature',
            ]);

            throw new ApiException(
                errorCode: 150440,
                message: 'invalid callback signature',
                status: Response::HTTP_UNPROCESSABLE_ENTITY,
                data: ['reason' => 'invalid_signature', 'callback_type' => 'refund'],
            );
        }

        if ($refundTransaction === null) {
            $this->logCallback($callbackIdentity, $payload, $headers, 'REJECTED', true, $receivedAt, null, [
                'reason' => 'refund_transaction_not_found',
            ]);

            throw new ApiException(
                errorCode: 150453,
                message: 'refund transaction not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'refund_transaction_not_found'],
            );
        }

        $refundAmount = $this->resolveAmount($payload);

        try {
            $execution = $this->idempotencyService->execute(
                IdempotencyRequestDto::fromPayload(
                    idempotencyKey: $callbackIdentity,
                    scope: 'wechat_refund_callback',
                    payload: $payload,
                    actorType: 'callback',
                    businessType: 'refund_callback',
                    lockSeconds: 30,
                ),
                function () use ($refundTransaction, $payload, $refundAmount): IdempotencyResponseDto {
                    if (! $refundTransaction->requestedAmount->isEqualTo($refundAmount)) {
                        throw new ApiException(
                            errorCode: 150431,
                            message: 'callback amount mismatch',
                            status: Response::HTTP_CONFLICT,
                            data: [
                                'reason' => 'amount_mismatch',
                                'expected_amount' => $refundTransaction->requestedAmount->toDecimalString(),
                                'requested_amount' => $refundAmount->toDecimalString(),
                            ],
                        );
                    }

                    if ($refundTransaction->status === 'SUCCEEDED') {
                        return new IdempotencyResponseDto(
                            responseCode: Response::HTTP_OK,
                            responseBody: $this->buildRefundCallbackPayload($refundTransaction, true),
                        );
                    }

                    $updated = new RefundTransaction(
                        id: $refundTransaction->id,
                        refundTransactionNo: $refundTransaction->refundTransactionNo,
                        refundNo: $refundTransaction->refundNo,
                        paymentOrderNo: $refundTransaction->paymentOrderNo,
                        businessType: $refundTransaction->businessType,
                        businessNo: $refundTransaction->businessNo,
                        channelCode: 'wechat',
                        status: 'SUCCEEDED',
                        requestedAmount: $refundTransaction->requestedAmount,
                        confirmedAmount: $refundAmount,
                        summaryAmount: $refundTransaction->summaryAmount,
                        paymentTransactionNo: $refundTransaction->paymentTransactionNo,
                        orderNo: $refundTransaction->orderNo,
                        renewalNo: $refundTransaction->renewalNo,
                        transactionNo: $refundTransaction->transactionNo,
                        outTradeNo: $refundTransaction->outTradeNo,
                        channelRefundNo: $this->resolveRefundChannelNo($payload),
                        reason: $refundTransaction->reason,
                        idempotencyKey: $refundTransaction->idempotencyKey,
                        rawRequest: $refundTransaction->rawRequest,
                        rawResponse: $payload,
                        refundedAt: $this->resolveOccurredAt($payload),
                        reconciledAt: $refundTransaction->reconciledAt,
                    );

                    $saved = $this->refundTransactionRepository->save($updated);

                    if ($saved->orderNo !== null) {
                        $this->orderApplicationService->refundOrder($saved->orderNo, [
                            'occurred_at' => $saved->refundedAt?->format('Y-m-d H:i:s'),
                            'refund_transaction_no' => $saved->refundTransactionNo,
                            'refund_no' => $saved->refundNo,
                            'channel_refund_no' => $saved->channelRefundNo,
                        ]);
                    }

                    return new IdempotencyResponseDto(
                        responseCode: Response::HTTP_OK,
                        responseBody: $this->buildRefundCallbackPayload($saved, false),
                    );
                },
            );
        } catch (\Throwable $throwable) {
            $this->logCallback($callbackIdentity, $payload, $headers, 'FAILED', true, $receivedAt, $refundTransaction, [
                'reason' => 'callback_failed',
                'exception' => $throwable::class,
                'message' => $throwable->getMessage(),
            ]);

            throw $throwable;
        }

        $savedRefund = $this->resolveRefundTransaction($payload) ?? $refundTransaction;

        $this->logCallback(
            $callbackIdentity,
            $payload,
            $headers,
            $execution->wasReplayed ? 'REPLAYED' : 'PROCESSED',
            true,
            $receivedAt,
            $savedRefund,
            [
                'replayed' => $execution->wasReplayed,
                'response_code' => $execution->responseCode,
            ],
            $callbackIdentity,
        );

        return (is_array($execution->responseBody) ? $execution->responseBody : []) + [
            'callback_type' => 'refund',
            'replayed' => $execution->wasReplayed,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveRefundTransaction(array $payload): ?RefundTransaction
    {
        if (isset($payload['refund_transaction_no']) && is_string($payload['refund_transaction_no'])) {
            return $this->refundTransactionRepository->findByRefundTransactionNo($payload['refund_transaction_no']);
        }

        foreach (['refund_no', 'out_refund_no'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                return $this->refundTransactionRepository->findByRefundNo($payload[$key]);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveAmount(array $payload): Money
    {
        if (isset($payload['amount'])) {
            return Money::fromDecimal((string) $payload['amount']);
        }

        if (isset($payload['refund_amount'])) {
            return Money::fromDecimal((string) $payload['refund_amount']);
        }

        if (isset($payload['refund_fee'])) {
            return new Money((int) $payload['refund_fee'], 'CNY');
        }

        return Money::zero();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveRefundChannelNo(array $payload): ?string
    {
        foreach (['refund_id', 'channel_refund_no'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                return $payload[$key];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveOccurredAt(array $payload): DateTimeImmutable
    {
        foreach (['occurred_at', 'success_time', 'refunded_at'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                return new DateTimeImmutable($payload[$key]);
            }
        }

        return new DateTimeImmutable();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildCallbackIdentity(array $payload): string
    {
        return sprintf(
            'wechat:refund:%s:%s',
            (string) ($payload['refund_no'] ?? $payload['out_refund_no'] ?? 'unknown'),
            (string) ($payload['refund_id'] ?? $payload['channel_refund_no'] ?? $payload['refund_transaction_no'] ?? 'unknown'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $meta
     */
    private function logCallback(
        string $callbackIdentity,
        array $payload,
        array $headers,
        string $status,
        bool $signatureVerified,
        DateTimeImmutable $receivedAt,
        ?RefundTransaction $refundTransaction,
        array $meta = [],
        ?string $idempotencyKey = null,
    ): void {
        $this->paymentCallbackLogRepository->create([
            'callback_log_no' => 'CBL-' . (string) Str::ulid(),
            'callback_identity' => $callbackIdentity,
            'idempotency_key' => $idempotencyKey,
            'payment_transaction_no' => $refundTransaction?->paymentTransactionNo,
            'payment_order_no' => $refundTransaction?->paymentOrderNo,
            'business_type' => $refundTransaction?->businessType,
            'business_no' => $refundTransaction?->businessNo,
            'order_no' => $refundTransaction?->orderNo,
            'channel_code' => 'wechat',
            'callback_type' => 'refund',
            'status' => $status,
            'signature_verified' => $signatureVerified,
            'payload' => $payload,
            'meta' => [
                'headers' => $headers,
                'refund_transaction_no' => $refundTransaction?->refundTransactionNo,
                'meta' => $meta,
            ],
            'received_at' => $receivedAt->format('Y-m-d H:i:s'),
            'processed_at' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
    }

    private function buildRefundPayload(RefundTransaction $transaction): array
    {
        return [
            'refund_transaction_no' => $transaction->refundTransactionNo,
            'refund_no' => $transaction->refundNo,
            'payment_order_no' => $transaction->paymentOrderNo,
            'order_no' => $transaction->orderNo,
            'status' => $transaction->status,
            'requested_amount' => $transaction->requestedAmount->toDecimalString(),
            'confirmed_amount' => $transaction->confirmedAmount->toDecimalString(),
            'channel_refund_no' => $transaction->channelRefundNo,
        ];
    }

    private function buildRefundCallbackPayload(RefundTransaction $transaction, bool $alreadyRefunded): array
    {
        return $this->buildRefundPayload($transaction) + [
            'already_refunded' => $alreadyRefunded,
        ];
    }
}
