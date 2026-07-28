<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Repositories;

use App\Modules\Payment\Domain\Contracts\RefundTransactionRepository;
use App\Modules\Payment\Domain\Entities\RefundTransaction;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentRefundTransactionRepository implements RefundTransactionRepository
{
    public function findByRefundTransactionNo(string $refundTransactionNo): ?RefundTransaction
    {
        $row = DB::table('refund_transactions')
            ->where('refund_transaction_no', $refundTransactionNo)
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function findByRefundNo(string $refundNo): ?RefundTransaction
    {
        $row = DB::table('refund_transactions')
            ->where('refund_no', $refundNo)
            ->orderByDesc('id')
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function findLatestByOrderNo(string $orderNo): ?RefundTransaction
    {
        $row = DB::table('refund_transactions')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function save(RefundTransaction $transaction): RefundTransaction
    {
        $payload = [
            'refund_transaction_no' => $transaction->refundTransactionNo,
            'refund_no' => $transaction->refundNo,
            'payment_order_no' => $transaction->paymentOrderNo,
            'business_type' => $transaction->businessType,
            'business_no' => $transaction->businessNo,
            'payment_transaction_no' => $transaction->paymentTransactionNo,
            'order_no' => $transaction->orderNo,
            'renewal_no' => $transaction->renewalNo,
            'transaction_no' => $transaction->transactionNo,
            'out_trade_no' => $transaction->outTradeNo,
            'channel_code' => $transaction->channelCode,
            'channel_refund_no' => $transaction->channelRefundNo,
            'status' => $transaction->status,
            'currency' => $transaction->requestedAmount->currency,
            'requested_amount' => $transaction->requestedAmount->toDecimalString(),
            'confirmed_amount' => $transaction->confirmedAmount->toDecimalString(),
            'summary_amount' => $transaction->summaryAmount->toDecimalString(),
            'reason' => $transaction->reason ?? '',
            'idempotency_key' => $transaction->idempotencyKey,
            'raw_request' => $transaction->rawRequest !== null
                ? json_encode($transaction->rawRequest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            'raw_response' => $transaction->rawResponse !== null
                ? json_encode($transaction->rawResponse, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            'refunded_at' => $transaction->refundedAt?->format('Y-m-d H:i:s'),
            'reconciled_at' => $transaction->reconciledAt?->format('Y-m-d H:i:s'),
            'updated_at' => now(),
        ];

        if ($transaction->id === null) {
            $payload['created_at'] = now();
            DB::table('refund_transactions')->insert($payload);

            return $this->findByRefundTransactionNo($transaction->refundTransactionNo) ?? $transaction;
        }

        DB::table('refund_transactions')
            ->where('id', $transaction->id)
            ->update($payload);

        return $this->findByRefundTransactionNo($transaction->refundTransactionNo) ?? $transaction;
    }

    private function mapTransaction(object $row): RefundTransaction
    {
        return new RefundTransaction(
            id: (int) $row->id,
            refundTransactionNo: (string) $row->refund_transaction_no,
            refundNo: (string) $row->refund_no,
            paymentOrderNo: $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
            businessType: $row->business_type !== null ? (string) $row->business_type : null,
            businessNo: $row->business_no !== null ? (string) $row->business_no : null,
            channelCode: (string) $row->channel_code,
            status: (string) $row->status,
            requestedAmount: Money::fromDecimal((string) $row->requested_amount, (string) $row->currency),
            confirmedAmount: Money::fromDecimal((string) $row->confirmed_amount, (string) $row->currency),
            summaryAmount: Money::fromDecimal((string) $row->summary_amount, (string) $row->currency),
            paymentTransactionNo: $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
            orderNo: $row->order_no !== null ? (string) $row->order_no : null,
            renewalNo: $row->renewal_no !== null ? (string) $row->renewal_no : null,
            transactionNo: $row->transaction_no !== null ? (string) $row->transaction_no : null,
            outTradeNo: $row->out_trade_no !== null ? (string) $row->out_trade_no : null,
            channelRefundNo: $row->channel_refund_no !== null ? (string) $row->channel_refund_no : null,
            reason: $row->reason !== null ? (string) $row->reason : null,
            idempotencyKey: $row->idempotency_key !== null ? (string) $row->idempotency_key : null,
            rawRequest: is_string($row->raw_request) ? json_decode($row->raw_request, true, 512, JSON_THROW_ON_ERROR) : $row->raw_request,
            rawResponse: is_string($row->raw_response) ? json_decode($row->raw_response, true, 512, JSON_THROW_ON_ERROR) : $row->raw_response,
            refundedAt: $row->refunded_at !== null ? new DateTimeImmutable((string) $row->refunded_at) : null,
            reconciledAt: $row->reconciled_at !== null ? new DateTimeImmutable((string) $row->reconciled_at) : null,
        );
    }
}
