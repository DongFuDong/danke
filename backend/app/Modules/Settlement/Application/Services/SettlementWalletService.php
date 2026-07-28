<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use InvalidArgumentException;

class SettlementWalletService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $wallets = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $transactionsByIdempotencyKey = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $transactions = [];

    private int $nextWalletId = 1;

    private int $nextTransactionId = 1;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function post(array $payload): array
    {
        $idempotencyKey = $this->readString($payload, 'idempotency_key')
            ?? sprintf('settlement:%s:%s', $payload['transaction_type'] ?? 'draft', $payload['source_id'] ?? 'draft');

        if (isset($this->transactionsByIdempotencyKey[$idempotencyKey])) {
            return $this->transactionsByIdempotencyKey[$idempotencyKey];
        }

        $wallet = $this->wallet(
            franchiseeId: $this->readInt($payload['franchisee_id'] ?? null),
            walletType: $this->readString($payload, 'wallet_type') ?? 'settlement'
        );
        $transactionType = $this->readString($payload, 'transaction_type') ?? 'credit';
        $amount = $this->normalizeAmount($payload['amount'] ?? '0.00');
        $beforeAvailable = $wallet['available_balance'];
        $beforeFrozen = $wallet['frozen_balance'];

        [$afterAvailable, $afterFrozen] = $this->applyWalletChange(
            $transactionType,
            $beforeAvailable,
            $beforeFrozen,
            $amount,
        );

        $wallet['available_balance'] = $afterAvailable;
        $wallet['frozen_balance'] = $afterFrozen;
        $wallet['updated_at'] = $payload['occurred_at'] ?? date(DATE_ATOM);
        $this->wallets[$this->walletKey($wallet['franchisee_id'], $wallet['wallet_type'])] = $wallet;

        $transaction = [
            'id' => $this->nextTransactionId++,
            'wallet_id' => $wallet['id'],
            'franchisee_id' => $wallet['franchisee_id'],
            'wallet_type' => $wallet['wallet_type'],
            'transaction_type' => $transactionType,
            'amount' => $amount,
            'before_available_balance' => $beforeAvailable,
            'after_available_balance' => $afterAvailable,
            'before_frozen_balance' => $beforeFrozen,
            'after_frozen_balance' => $afterFrozen,
            'source_module' => $payload['source_module'] ?? 'settlement',
            'source_type' => $payload['source_type'] ?? 'manual',
            'source_id' => $payload['source_id'] ?? null,
            'idempotency_key' => $idempotencyKey,
            'occurred_at' => $wallet['updated_at'],
        ];

        $this->transactions[] = $transaction;
        $this->transactionsByIdempotencyKey[$idempotencyKey] = $transaction;

        return $transaction;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function snapshot(int $franchiseeId, string $walletType = 'settlement'): ?array
    {
        return $this->wallets[$this->walletKey($franchiseeId, $walletType)] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function transactions(): array
    {
        return $this->transactions;
    }

    private function wallet(?int $franchiseeId, string $walletType): array
    {
        $key = $this->walletKey($franchiseeId, $walletType);

        if (! isset($this->wallets[$key])) {
            $this->wallets[$key] = [
                'id' => $this->nextWalletId++,
                'franchisee_id' => $franchiseeId,
                'wallet_type' => $walletType,
                'available_balance' => '0.00',
                'frozen_balance' => '0.00',
                'status' => 'active',
                'created_at' => date(DATE_ATOM),
                'updated_at' => date(DATE_ATOM),
                'separate_from_member_wallet_transactions' => true,
            ];
        }

        return $this->wallets[$key];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function applyWalletChange(
        string $transactionType,
        string $beforeAvailable,
        string $beforeFrozen,
        string $amount
    ): array {
        $available = $this->toCents($beforeAvailable);
        $frozen = $this->toCents($beforeFrozen);
        $delta = $this->toCents($amount);

        return match ($transactionType) {
            'credit' => [
                $this->formatAmount($available + $delta),
                $this->formatAmount($frozen),
            ],
            'debit' => $this->debitAvailable($available, $frozen, $delta),
            'freeze' => $this->freezeAmount($available, $frozen, $delta),
            'release' => $this->releaseFrozen($available, $frozen, $delta),
            'payout' => $this->consumeFrozen($available, $frozen, $delta),
            default => throw new InvalidArgumentException('Unsupported settlement wallet transaction type.'),
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function debitAvailable(int $available, int $frozen, int $delta): array
    {
        if ($delta > $available) {
            throw new InvalidArgumentException('Insufficient available settlement balance.');
        }

        return [
            $this->formatAmount($available - $delta),
            $this->formatAmount($frozen),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function freezeAmount(int $available, int $frozen, int $delta): array
    {
        if ($delta > $available) {
            throw new InvalidArgumentException('Insufficient available settlement balance for freeze.');
        }

        return [
            $this->formatAmount($available - $delta),
            $this->formatAmount($frozen + $delta),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function releaseFrozen(int $available, int $frozen, int $delta): array
    {
        if ($delta > $frozen) {
            throw new InvalidArgumentException('Insufficient frozen settlement balance for release.');
        }

        return [
            $this->formatAmount($available + $delta),
            $this->formatAmount($frozen - $delta),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function consumeFrozen(int $available, int $frozen, int $delta): array
    {
        if ($delta > $frozen) {
            throw new InvalidArgumentException('Insufficient frozen settlement balance for payout.');
        }

        return [
            $this->formatAmount($available),
            $this->formatAmount($frozen - $delta),
        ];
    }

    private function walletKey(?int $franchiseeId, string $walletType): string
    {
        return sprintf('%s:%s', $franchiseeId ?? 0, $walletType);
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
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

    private function readInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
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
