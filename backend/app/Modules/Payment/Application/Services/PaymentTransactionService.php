<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\Entities\PaymentTransaction;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

class PaymentTransactionService
{
    /**
     * @param array<string, mixed> $context
     */
    public function createPendingTransaction(
        PaymentRequestDto $request,
        array $context = [],
    ): PaymentTransaction {
        $requestedAmount = Money::fromDecimal($request->amount, $request->currency);

        return new PaymentTransaction(
            id: null,
            paymentTransactionNo: (string) ($context['payment_transaction_no'] ?? ('PTX-' . $request->paymentOrderNo)),
            paymentOrderNo: $request->paymentOrderNo,
            businessType: isset($context['business_type']) ? (string) $context['business_type'] : 'order',
            businessNo: isset($context['business_no']) ? (string) $context['business_no'] : ($context['order_no'] ?? null),
            orderNo: $context['order_no'] ?? null,
            renewalNo: $context['renewal_no'] ?? null,
            channelCode: (string) ($context['channel_code'] ?? 'placeholder_money_gateway'),
            status: PaymentResultDto::STATUS_PENDING,
            requestedAmount: $requestedAmount,
            confirmedAmount: Money::zero($request->currency),
            summaryAmount: $requestedAmount,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            payScene: $request->scene,
            payerId: $request->payerId,
            idempotencyKey: isset($context['idempotency_key']) ? (string) $context['idempotency_key'] : null,
            rawRequest: [
                'subject' => $request->subject,
                'description' => $request->description,
                'callback_url' => $request->callbackUrl,
                'metadata' => $request->metadata,
            ],
        );
    }

    public function syncGatewayResult(
        PaymentTransaction $transaction,
        PaymentResultDto $result,
    ): PaymentTransaction {
        $confirmedAmount = $transaction->confirmedAmount;

        if ($result->status === PaymentResultDto::STATUS_SUCCEEDED && $result->amount !== null) {
            $confirmedAmount = Money::fromDecimal($result->amount, $transaction->requestedAmount->currency);
        }

        return new PaymentTransaction(
            id: $transaction->id,
            paymentTransactionNo: $transaction->paymentTransactionNo,
            paymentOrderNo: $transaction->paymentOrderNo,
            businessType: $transaction->businessType,
            businessNo: $transaction->businessNo,
            orderNo: $transaction->orderNo,
            renewalNo: $transaction->renewalNo,
            channelCode: $result->channelCode,
            status: $result->status,
            requestedAmount: $transaction->requestedAmount,
            confirmedAmount: $confirmedAmount,
            summaryAmount: $transaction->summaryAmount,
            transactionNo: $result->transactionNo ?? $transaction->transactionNo,
            outTradeNo: $result->outTradeNo ?? $transaction->outTradeNo,
            channelTradeNo: $result->channelTradeNo ?? $transaction->channelTradeNo,
            payScene: $transaction->payScene,
            payerId: $transaction->payerId,
            idempotencyKey: $transaction->idempotencyKey,
            rawRequest: $transaction->rawRequest,
            rawResponse: $result->rawPayload,
            paidAt: $result->status === PaymentResultDto::STATUS_SUCCEEDED ? new DateTimeImmutable() : null,
            reconciledAt: $transaction->reconciledAt,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function reconcile(
        PaymentTransaction $transaction,
        ?PaymentResultDto $channelResult = null,
    ): array {
        return [
            'module' => 'Payment',
            'action' => 'reconcile_payment_transaction',
            'status' => 'placeholder',
            'transaction_no' => $transaction->paymentTransactionNo,
            'channel_code' => $channelResult?->channelCode ?? $transaction->channelCode,
            'requested_amount' => $transaction->requestedAmount->toDecimalString(),
            'confirmed_amount' => $channelResult?->amount ?? $transaction->confirmedAmount->toDecimalString(),
            'paid_at' => (new DateTimeImmutable())->format(DATE_ATOM),
            'supports_reconcile_reuse' => true,
        ];
    }
}
