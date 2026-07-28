<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

class SettlementWithdrawalService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $requests = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $payoutRecords = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $logs = [];

    private int $nextRequestId = 1;

    private int $nextPayoutId = 1;

    public function __construct(
        private readonly SettlementWalletService $settlementWalletService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function apply(array $payload): array
    {
        $requestNo = $this->readString($payload, 'request_no')
            ?? sprintf('WD-%04d', $this->nextRequestId);
        $amount = $this->normalizeAmount($payload['amount'] ?? '0.00');
        $feeAmount = $this->normalizeAmount($payload['fee_amount'] ?? '0.00');
        $netAmount = $this->formatAmount($this->toCents($amount) - $this->toCents($feeAmount));
        $freezeTransaction = $this->settlementWalletService->post([
            'franchisee_id' => $payload['franchisee_id'] ?? null,
            'wallet_type' => $payload['wallet_type'] ?? 'settlement',
            'transaction_type' => 'freeze',
            'amount' => $amount,
            'source_module' => 'settlement',
            'source_type' => 'withdraw_request',
            'source_id' => $requestNo,
            'idempotency_key' => sprintf('withdraw:freeze:%s', $requestNo),
            'occurred_at' => $payload['occurred_at'] ?? date(DATE_ATOM),
        ]);

        $request = [
            'id' => $this->nextRequestId++,
            'request_no' => $requestNo,
            'franchisee_id' => $payload['franchisee_id'] ?? null,
            'wallet_type' => $payload['wallet_type'] ?? 'settlement',
            'amount' => $amount,
            'fee_amount' => $feeAmount,
            'net_amount' => $netAmount,
            'status' => 'pending_review',
            'freeze_transaction_id' => $freezeTransaction['id'],
            'idempotency_key' => $payload['idempotency_key'] ?? sprintf('withdraw:request:%s', $requestNo),
            'requested_at' => $freezeTransaction['occurred_at'],
        ];

        $this->requests[$requestNo] = $request;
        $this->logs[] = [
            'request_no' => $requestNo,
            'action' => 'requested',
            'after' => $request,
            'occurred_at' => $request['requested_at'],
        ];

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    public function reject(string $requestNo, ?string $reason = null): array
    {
        $request = $this->requests[$requestNo];
        $before = $request;
        $releaseTransaction = $this->settlementWalletService->post([
            'franchisee_id' => $request['franchisee_id'],
            'wallet_type' => $request['wallet_type'],
            'transaction_type' => 'release',
            'amount' => $request['amount'],
            'source_module' => 'settlement',
            'source_type' => 'withdraw_rejected',
            'source_id' => $requestNo,
            'idempotency_key' => sprintf('withdraw:release:%s', $requestNo),
        ]);

        $request['status'] = 'rejected';
        $request['rejected_reason'] = $reason;
        $request['release_transaction_id'] = $releaseTransaction['id'];
        $request['updated_at'] = $releaseTransaction['occurred_at'];
        $this->requests[$requestNo] = $request;
        $this->logs[] = [
            'request_no' => $requestNo,
            'action' => 'rejected',
            'before' => $before,
            'after' => $request,
            'occurred_at' => $request['updated_at'],
        ];

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    public function markPayoutSucceeded(string $requestNo, ?string $externalTradeNo = null): array
    {
        $request = $this->requests[$requestNo];
        $before = $request;
        $payoutTransaction = $this->settlementWalletService->post([
            'franchisee_id' => $request['franchisee_id'],
            'wallet_type' => $request['wallet_type'],
            'transaction_type' => 'payout',
            'amount' => $request['amount'],
            'source_module' => 'settlement',
            'source_type' => 'withdraw_payout',
            'source_id' => $requestNo,
            'idempotency_key' => sprintf('withdraw:payout:%s', $requestNo),
        ]);

        $payoutRecord = [
            'id' => $this->nextPayoutId++,
            'request_no' => $requestNo,
            'payout_no' => sprintf('PO-%04d', $this->nextPayoutId - 1),
            'status' => 'succeeded',
            'submitted_amount' => $request['amount'],
            'paid_amount' => $request['net_amount'],
            'external_trade_no' => $externalTradeNo,
            'wallet_transaction_id' => $payoutTransaction['id'],
            'processed_at' => $payoutTransaction['occurred_at'],
        ];

        $this->payoutRecords[] = $payoutRecord;
        $request['status'] = 'paid';
        $request['payout_record_id'] = $payoutRecord['id'];
        $request['updated_at'] = $payoutRecord['processed_at'];
        $this->requests[$requestNo] = $request;
        $this->logs[] = [
            'request_no' => $requestNo,
            'action' => 'paid',
            'before' => $before,
            'after' => $request,
            'occurred_at' => $request['updated_at'],
        ];

        return $request;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function request(string $requestNo): ?array
    {
        return $this->requests[$requestNo] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function payoutRecords(): array
    {
        return $this->payoutRecords;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function logs(): array
    {
        return $this->logs;
    }

    private function normalizeAmount(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return '0.00';
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function readString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
