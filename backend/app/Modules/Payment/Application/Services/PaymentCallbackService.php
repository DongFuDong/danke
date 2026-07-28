<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\Payment\Domain\Contracts\PaymentCallbackLogRepository;
use App\Modules\Payment\Domain\Contracts\PaymentTransactionRepository;
use App\Modules\Payment\Domain\Entities\PaymentTransaction;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PaymentCallbackService
{
    public function __construct(
        private readonly PaymentTransactionRepository $paymentTransactionRepository,
        private readonly PaymentCallbackLogRepository $paymentCallbackLogRepository,
        private readonly WechatCallbackSignatureService $signatureService,
        private readonly IdempotencyService $idempotencyService,
        private readonly OrderApplicationService $orderApplicationService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers
     * @return array<string, mixed>
     */
    public function handleWechatPayCallback(array $payload, array $headers = []): array
    {
        $receivedAt = new DateTimeImmutable();
        $callbackIdentity = $this->buildCallbackIdentity($payload);
        $signatureVerified = $this->signatureService->verify($payload);
        $transaction = $this->resolvePaymentTransaction($payload);

        if (! $signatureVerified) {
            $this->logCallback(
                callbackIdentity: $callbackIdentity,
                payload: $payload,
                headers: $headers,
                status: 'REJECTED',
                signatureVerified: false,
                receivedAt: $receivedAt,
                transaction: $transaction,
                meta: ['reason' => 'invalid_signature'],
            );

            throw new ApiException(
                errorCode: 150440,
                message: 'invalid callback signature',
                status: Response::HTTP_UNPROCESSABLE_ENTITY,
                data: ['reason' => 'invalid_signature', 'callback_type' => 'pay'],
            );
        }

        if ($transaction === null) {
            $this->logCallback(
                callbackIdentity: $callbackIdentity,
                payload: $payload,
                headers: $headers,
                status: 'REJECTED',
                signatureVerified: true,
                receivedAt: $receivedAt,
                transaction: null,
                meta: ['reason' => 'payment_transaction_not_found'],
            );

            throw new ApiException(
                errorCode: 150404,
                message: 'payment transaction not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'payment_transaction_not_found'],
            );
        }

        $settledAmount = $this->resolveAmount($payload);

        try {
            $execution = $this->idempotencyService->execute(
                IdempotencyRequestDto::fromPayload(
                    idempotencyKey: $callbackIdentity,
                    scope: 'wechat_pay_callback',
                    payload: $payload,
                    actorType: 'callback',
                    businessType: 'payment_callback',
                    lockSeconds: 30,
                ),
                function () use ($transaction, $payload, $settledAmount): IdempotencyResponseDto {
                    if (! $transaction->requestedAmount->isEqualTo($settledAmount)) {
                        throw new ApiException(
                            errorCode: 150431,
                            message: 'callback amount mismatch',
                            status: Response::HTTP_CONFLICT,
                            data: [
                                'reason' => 'amount_mismatch',
                                'expected_amount' => $transaction->requestedAmount->toDecimalString(),
                                'requested_amount' => $settledAmount->toDecimalString(),
                            ],
                        );
                    }

                    if ($transaction->status === 'SUCCEEDED') {
                        return new IdempotencyResponseDto(
                            responseCode: Response::HTTP_OK,
                            responseBody: $this->buildSuccessPayload($transaction, true),
                        );
                    }

                    $updatedTransaction = new PaymentTransaction(
                        id: $transaction->id,
                        paymentTransactionNo: $transaction->paymentTransactionNo,
                        paymentOrderNo: $transaction->paymentOrderNo,
                        businessType: $transaction->businessType,
                        businessNo: $transaction->businessNo,
                        orderNo: $transaction->orderNo,
                        renewalNo: $transaction->renewalNo,
                        channelCode: 'wechat',
                        status: 'SUCCEEDED',
                        requestedAmount: $transaction->requestedAmount,
                        confirmedAmount: $settledAmount,
                        summaryAmount: $transaction->summaryAmount,
                        transactionNo: $transaction->transactionNo,
                        outTradeNo: $transaction->outTradeNo,
                        channelTradeNo: $this->resolveChannelTradeNo($payload),
                        payScene: $transaction->payScene,
                        payerId: $transaction->payerId,
                        idempotencyKey: $transaction->idempotencyKey,
                        rawRequest: $transaction->rawRequest,
                        rawResponse: $payload,
                        paidAt: $this->resolveOccurredAt($payload),
                        reconciledAt: $transaction->reconciledAt,
                    );

                    $savedTransaction = $this->paymentTransactionRepository->save($updatedTransaction);
                    $orderResult = $this->orderApplicationService->markPaid(
                        $savedTransaction->orderNo ?? throw new ApiException(
                            errorCode: 150432,
                            message: 'payment transaction missing order relation',
                            status: Response::HTTP_CONFLICT,
                        ),
                        [
                            'occurred_at' => $savedTransaction->paidAt?->format('Y-m-d H:i:s'),
                            'payment_transaction_no' => $savedTransaction->paymentTransactionNo,
                            'payment_order_no' => $savedTransaction->paymentOrderNo,
                            'channel_trade_no' => $savedTransaction->channelTradeNo,
                            'out_trade_no' => $savedTransaction->outTradeNo,
                        ],
                    );

                    return new IdempotencyResponseDto(
                        responseCode: Response::HTTP_OK,
                        responseBody: $this->buildSuccessPayload(
                            $savedTransaction,
                            false,
                            $orderResult['order']->status ?? null,
                        ),
                    );
                },
            );
        } catch (\Throwable $throwable) {
            $this->logCallback(
                callbackIdentity: $callbackIdentity,
                payload: $payload,
                headers: $headers,
                status: 'FAILED',
                signatureVerified: true,
                receivedAt: $receivedAt,
                transaction: $transaction,
                meta: [
                    'reason' => 'callback_failed',
                    'exception' => $throwable::class,
                    'message' => $throwable->getMessage(),
                ],
            );

            throw $throwable;
        }

        $responseBody = is_array($execution->responseBody) ? $execution->responseBody : [];
        $savedTransaction = $this->resolvePaymentTransaction($payload) ?? $transaction;

        $this->logCallback(
            callbackIdentity: $callbackIdentity,
            payload: $payload,
            headers: $headers,
            status: $execution->wasReplayed ? 'REPLAYED' : 'PROCESSED',
            signatureVerified: true,
            receivedAt: $receivedAt,
            transaction: $savedTransaction,
            meta: [
                'replayed' => $execution->wasReplayed,
                'response_code' => $execution->responseCode,
            ],
            idempotencyKey: $callbackIdentity,
        );

        return $responseBody + [
            'callback_type' => 'pay',
            'replayed' => $execution->wasReplayed,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolvePaymentTransaction(array $payload): ?PaymentTransaction
    {
        if (isset($payload['payment_transaction_no']) && is_string($payload['payment_transaction_no'])) {
            return $this->paymentTransactionRepository->findByPaymentTransactionNo($payload['payment_transaction_no']);
        }

        if (isset($payload['payment_order_no']) && is_string($payload['payment_order_no'])) {
            return $this->paymentTransactionRepository->findByPaymentOrderNo($payload['payment_order_no']);
        }

        if (isset($payload['out_trade_no']) && is_string($payload['out_trade_no'])) {
            return $this->paymentTransactionRepository->findByOutTradeNo($payload['out_trade_no']);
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

        if (isset($payload['cash_fee'])) {
            return Money::fromDecimal((string) $payload['cash_fee']);
        }

        if (isset($payload['total_amount'])) {
            return Money::fromDecimal((string) $payload['total_amount']);
        }

        if (isset($payload['total_fee'])) {
            return new Money((int) $payload['total_fee'], 'CNY');
        }

        return Money::zero();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveChannelTradeNo(array $payload): ?string
    {
        foreach (['transaction_id', 'channel_trade_no'] as $key) {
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
        foreach (['occurred_at', 'success_time', 'paid_at'] as $key) {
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
            'wechat:pay:%s:%s',
            (string) ($payload['out_trade_no'] ?? $payload['payment_order_no'] ?? 'unknown'),
            (string) ($payload['transaction_id'] ?? $payload['channel_trade_no'] ?? $payload['payment_transaction_no'] ?? 'unknown'),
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
        ?PaymentTransaction $transaction,
        array $meta = [],
        ?string $idempotencyKey = null,
    ): void {
        $this->paymentCallbackLogRepository->create([
            'callback_log_no' => 'CBL-' . (string) Str::ulid(),
            'callback_identity' => $callbackIdentity,
            'idempotency_key' => $idempotencyKey,
            'payment_transaction_no' => $transaction?->paymentTransactionNo,
            'payment_order_no' => $transaction?->paymentOrderNo,
            'business_type' => $transaction?->businessType,
            'business_no' => $transaction?->businessNo,
            'order_no' => $transaction?->orderNo,
            'channel_code' => 'wechat',
            'callback_type' => 'pay',
            'status' => $status,
            'signature_verified' => $signatureVerified,
            'payload' => $payload,
            'meta' => [
                'headers' => $headers,
                'meta' => $meta,
            ],
            'received_at' => $receivedAt->format('Y-m-d H:i:s'),
            'processed_at' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
    }

    private function buildSuccessPayload(
        PaymentTransaction $transaction,
        bool $alreadyPaid,
        ?string $orderStatus = null,
    ): array {
        return [
            'payment_transaction_no' => $transaction->paymentTransactionNo,
            'payment_order_no' => $transaction->paymentOrderNo,
            'order_no' => $transaction->orderNo,
            'status' => $transaction->status,
            'already_paid' => $alreadyPaid,
            'order_status' => $orderStatus,
        ];
    }
}
