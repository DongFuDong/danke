<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Booking\Domain\Constants\BookingIdempotencyKey;
use App\Modules\Booking\Domain\Events\BookingCreated;
use App\Modules\Booking\Domain\Events\BookingPaid;
use App\Modules\Booking\Domain\Events\BookingRefundRequested;
use App\Modules\Booking\Domain\Events\BookingRefunded;
use App\Modules\Booking\Domain\Events\BookingRenewPaid;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\Gateways\MoneyChannelGateway;
use App\Modules\Payment\Infrastructure\Gateways\FakePaymentGateway;
use App\Modules\Payment\Infrastructure\Gateways\FakeRefundGateway;
use App\Shared\Support\Idempotency\DTO\IdempotencyExecutionResultDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;

class BookingPaymentService
{
    public function __construct(
        private readonly ?MoneyChannelGateway $paymentGateway = null,
        private readonly ?FakeRefundGateway $refundGateway = null,
        private readonly ?IdempotencyService $idempotencyService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPayment(array $payload): array
    {
        $reservationNo = (string) ($payload['reservation_no'] ?? 'booking-payment-placeholder');
        $paymentGroupNo = (string) ($payload['payment_group_no'] ?? sprintf('PG-%s', strtoupper(substr(md5($reservationNo), 0, 12))));
        $amount = (string) ($payload['amount'] ?? '0.00');

        $request = new PaymentRequestDto(
            paymentOrderNo: $paymentGroupNo,
            transactionNo: (string) ($payload['transaction_no'] ?? $paymentGroupNo),
            outTradeNo: (string) ($payload['out_trade_no'] ?? $reservationNo),
            amount: $amount,
            scene: 'booking_create',
            metadata: $payload,
        );

        $result = $this->paymentGateway()->createPayment($request);

        return [
            'service' => self::class,
            'action' => 'create_payment',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'payment_group_no' => $paymentGroupNo,
            'gateway' => $this->paymentGateway()::class,
            'gateway_status' => $result->status,
            'booking_event' => BookingCreated::class,
            'delegates_to' => 'PaymentCenter',
            'message' => 'BookingPaymentService creates booking payment coordination only and translates reservation creation into a payment-facing request.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPaymentIntent(array $payload): array
    {
        $result = $this->createPayment($payload);
        $result['action'] = 'create_payment_intent';

        return $result;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function handlePaymentSucceeded(string $reservationNo, array $payload = []): array
    {
        $isRenew = (bool) ($payload['is_renew'] ?? false);
        $eventClass = $isRenew ? BookingRenewPaid::class : BookingPaid::class;
        $idempotency = $this->runIdempotentCallback(
            scope: BookingIdempotencyKey::PAYMENT_CALLBACK,
            identity: $this->callbackIdentity(
                (string) ($payload['channel'] ?? 'unknown'),
                (string) ($payload['out_trade_no'] ?? $reservationNo),
                (string) ($payload['channel_trade_no'] ?? $reservationNo)
            ),
            payload: $payload,
            responseBody: [
                'booking_side_event' => $eventClass,
                'payment_fact_event' => 'PaymentSucceeded',
                'reservation_no' => $reservationNo,
            ],
        );

        return [
            'service' => self::class,
            'action' => 'handle_payment_succeeded',
            'status' => 'succeeded',
            'reservation_no' => $reservationNo,
            'idempotency_scope' => BookingIdempotencyKey::PAYMENT_CALLBACK,
            'idempotency' => $idempotency,
            'translated_event' => $eventClass,
            'event_chain' => [
                'payment_fact_event' => 'PaymentSucceeded',
                'booking_side_event' => $eventClass,
            ],
            'message' => 'BookingPaymentService translates payment fact events into booking-side payment events through one idempotent callback entry.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function requestRefund(string $reservationNo, array $payload = []): array
    {
        $refundGroupNo = (string) ($payload['refund_group_no'] ?? sprintf('RG-%s', strtoupper(substr(md5($reservationNo . '-refund'), 0, 12))));
        $request = new RefundRequestDto(
            refundNo: $refundGroupNo,
            transactionNo: (string) ($payload['transaction_no'] ?? $refundGroupNo),
            outTradeNo: (string) ($payload['out_trade_no'] ?? $reservationNo),
            amount: (string) ($payload['amount'] ?? '0.00'),
            reason: (string) ($payload['reason'] ?? 'booking_cancel'),
            metadata: $payload,
        );

        $result = $this->refundGateway()->requestRefund($request);

        return [
            'service' => self::class,
            'action' => 'request_refund',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'refund_group_no' => $refundGroupNo,
            'payload' => $payload,
            'gateway' => $this->refundGateway()::class,
            'gateway_status' => $result->status,
            'booking_event' => BookingRefundRequested::class,
            'delegates_to' => 'PaymentCenter',
            'message' => 'BookingPaymentService records a booking-side refund request and delegates actual refund execution to PaymentCenter.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function requestCancelRefund(string $reservationNo, array $payload = []): array
    {
        $result = $this->requestRefund($reservationNo, $payload);
        $result['action'] = 'request_cancel_refund';

        return $result;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function handleRefundSucceeded(string $reservationNo, array $payload = []): array
    {
        $refundGroupNo = (string) ($payload['refund_group_no'] ?? $payload['refund_no'] ?? sprintf('RG-%s', strtoupper(substr(md5($reservationNo), 0, 12))));
        $query = new RefundQueryDto(
            refundNo: $refundGroupNo,
            transactionNo: $payload['transaction_no'] ?? null,
            outTradeNo: $payload['out_trade_no'] ?? null,
            channelRefundNo: $payload['channel_refund_no'] ?? null,
        );
        $refundResult = $this->refundGateway()->queryRefund($query);

        $idempotency = $this->runIdempotentCallback(
            scope: BookingIdempotencyKey::REFUND_CALLBACK,
            identity: $this->callbackIdentity(
                (string) ($payload['channel'] ?? 'unknown'),
                (string) ($payload['out_trade_no'] ?? $reservationNo),
                (string) ($payload['channel_refund_no'] ?? $refundGroupNo)
            ),
            payload: $payload,
            responseBody: [
                'booking_side_event' => BookingRefunded::class,
                'refund_fact_event' => 'RefundSucceeded',
                'reservation_no' => $reservationNo,
            ],
        );

        return [
            'service' => self::class,
            'action' => 'handle_refund_succeeded',
            'status' => 'succeeded',
            'reservation_no' => $reservationNo,
            'refund_group_no' => $refundGroupNo,
            'gateway_status' => $refundResult->status,
            'idempotency_scope' => BookingIdempotencyKey::REFUND_CALLBACK,
            'idempotency' => $idempotency,
            'translated_event' => BookingRefunded::class,
            'event_chain' => [
                'refund_fact_event' => 'RefundSucceeded',
                'booking_side_event' => BookingRefunded::class,
            ],
            'message' => 'BookingPaymentService translates refund fact events into booking-side refund completion events.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function applyPaymentSucceeded(string $reservationNo): array
    {
        $result = $this->handlePaymentSucceeded($reservationNo, []);
        $result['action'] = 'apply_payment_succeeded';

        return $result;
    }

    private function paymentGateway(): MoneyChannelGateway
    {
        return $this->paymentGateway ?? new FakePaymentGateway();
    }

    private function refundGateway(): FakeRefundGateway
    {
        return $this->refundGateway ?? new FakeRefundGateway();
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $responseBody
     * @return array<string, mixed>
     */
    private function runIdempotentCallback(
        string $scope,
        string $identity,
        array $payload,
        array $responseBody,
    ): array {
        if ($this->idempotencyService === null) {
            return [
                'scope' => $scope,
                'identity' => $identity,
                'was_executed' => true,
                'was_replayed' => false,
                'response_body' => $responseBody,
            ];
        }

        $request = IdempotencyRequestDto::fromPayload(
            idempotencyKey: $identity,
            scope: $scope,
            payload: $payload,
            actorType: 'callback',
            businessType: $scope,
            lockSeconds: 30,
        );

        $execution = $this->idempotencyService->execute(
            $request,
            static fn (): IdempotencyResponseDto => new IdempotencyResponseDto(
                responseCode: 0,
                responseBody: $responseBody,
            )
        );

        return $this->normalizeIdempotencyResult($scope, $identity, $execution);
    }

    private function callbackIdentity(string $channel, string $outTradeNo, string $channelTradeNo): string
    {
        return sprintf('%s:%s:%s', $channel, $outTradeNo, $channelTradeNo);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeIdempotencyResult(
        string $scope,
        string $identity,
        IdempotencyExecutionResultDto $execution,
    ): array {
        return [
            'scope' => $scope,
            'identity' => $identity,
            'status' => $execution->status,
            'was_executed' => $execution->wasExecuted,
            'was_replayed' => $execution->wasReplayed,
            'response_body' => $execution->responseBody,
        ];
    }
}
