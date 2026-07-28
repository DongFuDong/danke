<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\OrderCenter\Domain\Contracts\OrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderRepository;
use App\Modules\Payment\Domain\Contracts\PaymentTransactionRepository;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\Entities\PaymentTransaction;
use App\Modules\Payment\Domain\Gateways\PaymentGateway;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\Exceptions\IdempotencyConflictException;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class OrderPaymentService
{
    public function __construct(
        private readonly PaymentGateway $paymentGateway,
        private readonly PaymentTransactionService $paymentTransactionService,
        private readonly PaymentTransactionRepository $paymentTransactionRepository,
        private readonly IdempotencyService $idempotencyService,
        private ?OrderRepository $orderRepository = null,
    ) {
        $this->orderRepository ??= new EloquentOrderRepository();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createOrderPayment(string $orderNo, array $payload): array
    {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            throw new ApiException(
                errorCode: 140404,
                message: 'order not found',
                status: Response::HTTP_NOT_FOUND,
                data: [
                    'reason' => 'order_not_found',
                    'order_no' => $orderNo,
                ],
            );
        }

        if ($order->status !== OrderStatus::PENDING_PAYMENT->value) {
            throw new ApiException(
                errorCode: 150409,
                message: 'order is not payable',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'order_not_payable',
                    'order_no' => $orderNo,
                    'order_status' => $order->status,
                ],
            );
        }

        $requestedAmount = Money::fromDecimal((string) $payload['amount']);
        $expectedAmount = Money::fromDecimal((string) ($order->amountSnapshot?->finalAmount ?? '0.00'));

        if (! $requestedAmount->isEqualTo($expectedAmount)) {
            throw new ApiException(
                errorCode: 150410,
                message: 'payment amount mismatch',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'amount_mismatch',
                    'order_no' => $orderNo,
                    'expected_amount' => $expectedAmount->toDecimalString(),
                    'requested_amount' => $requestedAmount->toDecimalString(),
                ],
            );
        }

        $channelCode = (string) ($payload['channel'] ?? $this->paymentGateway->channelCode());
        $idempotencyKey = $this->resolveIdempotencyKey($orderNo, $channelCode, $requestedAmount, $payload);
        $requestBody = [
            'order_no' => $orderNo,
            'amount' => $requestedAmount->toDecimalString(),
            'channel' => $channelCode,
            'payer_id' => $payload['payer_id'] ?? ($order->memberId !== null ? (string) $order->memberId : null),
            'callback_url' => $payload['callback_url'] ?? null,
            'metadata' => $payload['metadata'] ?? [],
        ];

        try {
            $result = $this->idempotencyService->execute(
                IdempotencyRequestDto::fromPayload(
                    idempotencyKey: $idempotencyKey,
                    scope: 'order_payment',
                    payload: $requestBody,
                    actorType: 'member',
                    actorId: $order->memberId,
                    businessType: 'order',
                    businessId: $order->id,
                    lockSeconds: 60,
                ),
                function () use ($orderNo, $order, $requestBody, $channelCode, $idempotencyKey): IdempotencyResponseDto {
                    $paymentOrderNo = 'PAY-' . (string) Str::ulid();
                    $paymentTransactionNo = 'PTX-' . (string) Str::ulid();
                    $transactionNo = 'TXN-' . (string) Str::ulid();
                    $outTradeNo = 'OUT-' . (string) Str::ulid();

                    $request = new PaymentRequestDto(
                        paymentOrderNo: $paymentOrderNo,
                        transactionNo: $transactionNo,
                        outTradeNo: $outTradeNo,
                        amount: (string) $requestBody['amount'],
                        currency: 'CNY',
                        subject: 'Order payment ' . $orderNo,
                        description: 'Pay order ' . $orderNo,
                        callbackUrl: is_string($requestBody['callback_url']) ? $requestBody['callback_url'] : null,
                        payerId: is_string($requestBody['payer_id']) ? $requestBody['payer_id'] : null,
                        scene: 'ORDER_PAY',
                        metadata: [
                            'order_no' => $orderNo,
                            'store_id' => $order->storeId,
                            'member_id' => $order->memberId,
                            'merchant_id' => $order->merchantId,
                        ] + (is_array($requestBody['metadata']) ? $requestBody['metadata'] : []),
                    );

                    return DB::transaction(function () use (
                        $request,
                        $paymentTransactionNo,
                        $channelCode,
                        $idempotencyKey,
                        $orderNo
                    ): IdempotencyResponseDto {
                        $pendingTransaction = $this->paymentTransactionService->createPendingTransaction(
                            $request,
                            [
                                'payment_transaction_no' => $paymentTransactionNo,
                                'business_type' => 'order',
                                'business_no' => $orderNo,
                                'order_no' => $orderNo,
                                'channel_code' => $channelCode,
                                'idempotency_key' => $idempotencyKey,
                            ],
                        );

                        $gatewayResult = $this->paymentGateway->createPayment($request);
                        $persistedTransaction = $this->paymentTransactionRepository->save(
                            $this->paymentTransactionService->syncGatewayResult($pendingTransaction, $gatewayResult),
                        );

                        return new IdempotencyResponseDto(
                            responseCode: Response::HTTP_CREATED,
                            responseBody: $this->buildResponsePayload($persistedTransaction, $gatewayResult),
                        );
                    });
                },
            );
        } catch (IdempotencyConflictException $exception) {
            throw new ApiException(
                errorCode: 150422,
                message: 'duplicate payment request conflict',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'idempotency_conflict',
                    'order_no' => $orderNo,
                    'idempotency_key' => $idempotencyKey,
                ],
                previous: $exception,
            );
        }

        if (! is_array($result->responseBody)) {
            throw new ApiException(
                errorCode: 150500,
                message: 'payment response invalid',
                status: Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        if ($result->wasReplayed) {
            return $result->responseBody + [
                'status' => 'replayed',
                'replayed' => true,
                'idempotency_key' => $idempotencyKey,
            ];
        }

        if (! $result->wasExecuted) {
            throw new ApiException(
                errorCode: 150423,
                message: 'payment request is processing',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'payment_processing',
                    'order_no' => $orderNo,
                    'idempotency_key' => $idempotencyKey,
                ],
            );
        }

        return $result->responseBody + [
            'status' => 'created',
            'replayed' => false,
            'idempotency_key' => $idempotencyKey,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildResponsePayload(
        PaymentTransaction $transaction,
        PaymentResultDto $gatewayResult,
    ): array {
        return [
            'order_no' => $transaction->orderNo,
            'payment_transaction' => [
                'payment_transaction_no' => $transaction->paymentTransactionNo,
                'payment_order_no' => $transaction->paymentOrderNo,
                'business_type' => $transaction->businessType,
                'business_no' => $transaction->businessNo,
                'channel_code' => $transaction->channelCode,
                'status' => $transaction->status,
                'requested_amount' => $transaction->requestedAmount->toDecimalString(),
                'confirmed_amount' => $transaction->confirmedAmount->toDecimalString(),
                'summary_amount' => $transaction->summaryAmount->toDecimalString(),
                'out_trade_no' => $transaction->outTradeNo,
                'transaction_no' => $transaction->transactionNo,
                'channel_trade_no' => $transaction->channelTradeNo,
            ],
            'pay_params' => $gatewayResult->rawPayload['pay_params'] ?? $gatewayResult->rawPayload,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveIdempotencyKey(
        string $orderNo,
        string $channelCode,
        Money $amount,
        array $payload,
    ): string {
        if (isset($payload['idempotency_key']) && is_string($payload['idempotency_key']) && $payload['idempotency_key'] !== '') {
            return $payload['idempotency_key'];
        }

        return sprintf(
            'order-pay:%s:%s:%s',
            $orderNo,
            $channelCode,
            $amount->toDecimalString(),
        );
    }
}
