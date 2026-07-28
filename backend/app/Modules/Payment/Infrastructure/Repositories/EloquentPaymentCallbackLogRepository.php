<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Repositories;

use App\Modules\Payment\Domain\Contracts\PaymentCallbackLogRepository;
use Illuminate\Support\Facades\DB;

class EloquentPaymentCallbackLogRepository implements PaymentCallbackLogRepository
{
    public function create(array $record): void
    {
        DB::table('payment_callback_logs')->insert([
            'callback_log_no' => (string) $record['callback_log_no'],
            'callback_identity' => $record['callback_identity'] ?? null,
            'idempotency_key' => $record['idempotency_key'] ?? null,
            'payment_transaction_no' => $record['payment_transaction_no'] ?? null,
            'payment_order_no' => $record['payment_order_no'] ?? null,
            'business_type' => $record['business_type'] ?? null,
            'business_no' => $record['business_no'] ?? null,
            'order_no' => $record['order_no'] ?? null,
            'channel_code' => (string) $record['channel_code'],
            'callback_type' => $record['callback_type'] ?? null,
            'status' => (string) ($record['status'] ?? 'RECEIVED'),
            'signature_verified' => (bool) ($record['signature_verified'] ?? false),
            'payload' => json_encode($record['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'meta' => isset($record['meta'])
                ? json_encode($record['meta'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            'received_at' => (string) $record['received_at'],
            'processed_at' => $record['processed_at'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
