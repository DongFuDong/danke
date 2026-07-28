<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;
use App\Modules\Payment\Domain\Entities\RefundTransaction;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

class RefundTransactionService
{
    /**
     * @param array<string, mixed> $context
     */
    public function createPendingTransaction(
        RefundRequestDto $request,
        array $context = [],
    ): RefundTransaction {
        $requestedAmount = Money::fromDecimal($request->amount);

        return new RefundTransaction(
            id: null,
            refundTransactionNo: (string) ($context['refund_transaction_no'] ?? ('RTX-' . $request->refundNo)),
            refundNo: $request->refundNo,
            paymentOrderNo: $context['payment_order_no'] ?? null,
            businessType: isset($context['business_type']) ? (string) $context['business_type'] : 'order',
            businessNo: isset($context['business_no']) ? (string) $context['business_no'] : ($context['order_no'] ?? null),
            channelCode: (string) ($context['channel_code'] ?? 'placeholder_money_gateway'),
            status: RefundResultDto::STATUS_PENDING,
            requestedAmount: $requestedAmount,
            confirmedAmount: Money::zero(),
            summaryAmount: $requestedAmount,
            paymentTransactionNo: $context['payment_transaction_no'] ?? null,
            orderNo: $context['order_no'] ?? null,
            renewalNo: $context['renewal_no'] ?? null,
            transactionNo: $request->transactionNo,
            outTradeNo: $request->outTradeNo,
            reason: $request->reason,
            idempotencyKey: isset($context['idempotency_key']) ? (string) $context['idempotency_key'] : null,
            rawRequest: [
                'callback_url' => $request->callbackUrl,
                'metadata' => $request->metadata,
            ],
        );
    }

    public function syncGatewayResult(
        RefundTransaction $transaction,
        RefundResultDto $result,
    ): RefundTransaction {
        $confirmedAmount = $transaction->confirmedAmount;

        if ($result->status === RefundResultDto::STATUS_SUCCEEDED && $result->amount !== null) {
            $confirmedAmount = Money::fromDecimal($result->amount);
        }

        return new RefundTransaction(
            id: $transaction->id,
            refundTransactionNo: $transaction->refundTransactionNo,
            refundNo: $transaction->refundNo,
            paymentOrderNo: $transaction->paymentOrderNo,
            businessType: $transaction->businessType,
            businessNo: $transaction->businessNo,
            channelCode: $result->channelCode,
            status: $result->status,
            requestedAmount: $transaction->requestedAmount,
            confirmedAmount: $confirmedAmount,
            summaryAmount: $transaction->summaryAmount,
            paymentTransactionNo: $transaction->paymentTransactionNo,
            orderNo: $transaction->orderNo,
            renewalNo: $transaction->renewalNo,
            transactionNo: $result->transactionNo ?? $transaction->transactionNo,
            outTradeNo: $result->outTradeNo ?? $transaction->outTradeNo,
            channelRefundNo: $result->channelRefundNo ?? $transaction->channelRefundNo,
            reason: $transaction->reason,
            idempotencyKey: $transaction->idempotencyKey,
            rawRequest: $transaction->rawRequest,
            rawResponse: $result->rawPayload,
            refundedAt: $result->status === RefundResultDto::STATUS_SUCCEEDED ? new DateTimeImmutable() : null,
            reconciledAt: $transaction->reconciledAt,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function reconcile(
        RefundTransaction $transaction,
        ?RefundResultDto $channelResult = null,
    ): array {
        return [
            'module' => 'Payment',
            'action' => 'reconcile_refund_transaction',
            'status' => 'placeholder',
            'refund_transaction_no' => $transaction->refundTransactionNo,
            'channel_code' => $channelResult?->channelCode ?? $transaction->channelCode,
            'requested_amount' => $transaction->requestedAmount->toDecimalString(),
            'confirmed_amount' => $channelResult?->amount ?? $transaction->confirmedAmount->toDecimalString(),
            'refunded_at' => (new DateTimeImmutable())->format(DATE_ATOM),
            'supports_reconcile_reuse' => true,
        ];
    }
}
