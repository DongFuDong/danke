<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Repositories;

use App\Modules\Payment\Domain\Contracts\PaymentTransactionRepository;
use App\Modules\Payment\Domain\Entities\PaymentTransaction;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentPaymentTransactionRepository implements PaymentTransactionRepository
{
    public function findByPaymentTransactionNo(string $paymentTransactionNo): ?PaymentTransaction
    {
        $row = DB::table('payment_transactions')
            ->where('payment_transaction_no', $paymentTransactionNo)
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function findByPaymentOrderNo(string $paymentOrderNo): ?PaymentTransaction
    {
        $row = DB::table('payment_transactions')
            ->where('payment_order_no', $paymentOrderNo)
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function findByOutTradeNo(string $outTradeNo): ?PaymentTransaction
    {
        $row = DB::table('payment_transactions')
            ->where('out_trade_no', $outTradeNo)
            ->orderByDesc('id')
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function findLatestByOrderNo(string $orderNo): ?PaymentTransaction
    {
        $row = DB::table('payment_transactions')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?PaymentTransaction
    {
        $row = DB::table('payment_transactions')
            ->where('idempotency_key', $idempotencyKey)
            ->orderByDesc('id')
            ->first();

        return $row ? $this->mapTransaction($row) : null;
    }

    public function save(PaymentTransaction $transaction): PaymentTransaction
    {
        $payload = [
            'payment_transaction_no' => $transaction->paymentTransactionNo,
            'payment_order_no' => $transaction->paymentOrderNo,
            'business_type' => $transaction->businessType,
            'business_no' => $transaction->businessNo,
            'order_no' => $transaction->orderNo,
            'renewal_no' => $transaction->renewalNo,
            'transaction_no' => $transaction->transactionNo,
            'out_trade_no' => $transaction->outTradeNo,
            'channel_code' => $transaction->channelCode,
            'channel_trade_no' => $transaction->channelTradeNo,
            'status' => $transaction->status,
            'currency' => $transaction->requestedAmount->currency,
            'requested_amount' => $transaction->requestedAmount->toDecimalString(),
            'confirmed_amount' => $transaction->confirmedAmount->toDecimalString(),
            'summary_amount' => $transaction->summaryAmount->toDecimalString(),
            'pay_scene' => $transaction->payScene,
            'payer_id' => $transaction->payerId,
            'idempotency_key' => $transaction->idempotencyKey,
            'raw_request' => $transaction->rawRequest !== null
                ? json_encode($transaction->rawRequest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            'raw_response' => $transaction->rawResponse !== null
                ? json_encode($transaction->rawResponse, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            'paid_at' => $transaction->paidAt?->format('Y-m-d H:i:s'),
            'reconciled_at' => $transaction->reconciledAt?->format('Y-m-d H:i:s'),
            'updated_at' => now(),
        ];

        if ($transaction->id === null) {
            $payload['created_at'] = now();
            DB::table('payment_transactions')->insert($payload);

            return $this->findByPaymentTransactionNo($transaction->paymentTransactionNo) ?? $transaction;
        }

        DB::table('payment_transactions')
            ->where('id', $transaction->id)
            ->update($payload);

        return $this->findByPaymentTransactionNo($transaction->paymentTransactionNo) ?? $transaction;
    }

    private function mapTransaction(object $row): PaymentTransaction
    {
        return new PaymentTransaction(
            id: (int) $row->id,
            paymentTransactionNo: (string) $row->payment_transaction_no,
            paymentOrderNo: (string) $row->payment_order_no,
            businessType: $row->business_type !== null ? (string) $row->business_type : null,
            businessNo: $row->business_no !== null ? (string) $row->business_no : null,
            orderNo: $row->order_no !== null ? (string) $row->order_no : null,
            renewalNo: $row->renewal_no !== null ? (string) $row->renewal_no : null,
            channelCode: (string) $row->channel_code,
            status: (string) $row->status,
            requestedAmount: Money::fromDecimal((string) $row->requested_amount, (string) $row->currency),
            confirmedAmount: Money::fromDecimal((string) $row->confirmed_amount, (string) $row->currency),
            summaryAmount: Money::fromDecimal((string) $row->summary_amount, (string) $row->currency),
            transactionNo: $row->transaction_no !== null ? (string) $row->transaction_no : null,
            outTradeNo: $row->out_trade_no !== null ? (string) $row->out_trade_no : null,
            channelTradeNo: $row->channel_trade_no !== null ? (string) $row->channel_trade_no : null,
            payScene: $row->pay_scene !== null ? (string) $row->pay_scene : null,
            payerId: $row->payer_id !== null ? (string) $row->payer_id : null,
            idempotencyKey: $row->idempotency_key !== null ? (string) $row->idempotency_key : null,
            rawRequest: is_string($row->raw_request) ? json_decode($row->raw_request, true, 512, JSON_THROW_ON_ERROR) : $row->raw_request,
            rawResponse: is_string($row->raw_response) ? json_decode($row->raw_response, true, 512, JSON_THROW_ON_ERROR) : $row->raw_response,
            paidAt: $row->paid_at !== null ? new DateTimeImmutable((string) $row->paid_at) : null,
            reconciledAt: $row->reconciled_at !== null ? new DateTimeImmutable((string) $row->reconciled_at) : null,
        );
    }
}
