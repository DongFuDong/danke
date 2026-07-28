<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Projectors;

use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;
use App\Modules\Wallet\Domain\DTO\WalletTransactionDto;
use DateTimeImmutable;

class AccountLedgerProjector
{
    public const VERSION = 'c44_v1';

    public function projectMemberTransaction(WalletTransactionDto $transaction): AccountLedgerEntryDto
    {
        $occurredAt = $transaction->occurredAt ?? new DateTimeImmutable();
        $projectionKey = sprintf('wallet_transactions:%d', $transaction->id ?? 0);

        return new AccountLedgerEntryDto(
            ledgerEntryNo: $this->entryNo('MW', $projectionKey),
            projectionKey: $projectionKey,
            ledgerSide: 'member_wallet',
            walletType: 'member',
            businessType: $transaction->transactionType->value,
            direction: $transaction->direction->value,
            amount: $transaction->totalAmount,
            userId: $transaction->userId,
            franchiseeId: $transaction->franchiseeId,
            walletAccountId: $transaction->walletAccountId,
            principalAmount: $transaction->principalAmount,
            giftAmount: $transaction->giftAmount,
            sourceModule: $transaction->sourceModule,
            sourceType: $transaction->sourceType,
            sourceId: $transaction->sourceId,
            truthTable: 'wallet_transactions',
            isProjectionOnly: true,
            caliberKeys: $this->memberCalibers($transaction->transactionType->value),
            occurredAt: $occurredAt,
            projectorVersion: self::VERSION,
            remark: $transaction->remark,
        );
    }

    /**
     * @param array<string, mixed> $transaction
     */
    public function projectSettlementTransaction(array $transaction): AccountLedgerEntryDto
    {
        $projectionKey = sprintf('franchisee_wallet_transactions:%s', (string) ($transaction['id'] ?? '0'));

        return new AccountLedgerEntryDto(
            ledgerEntryNo: $this->entryNo('SW', $projectionKey),
            projectionKey: $projectionKey,
            ledgerSide: 'settlement_wallet',
            walletType: (string) ($transaction['wallet_type'] ?? 'settlement'),
            businessType: $this->settlementBusinessType($transaction),
            direction: $this->settlementDirection((string) ($transaction['transaction_type'] ?? 'credit')),
            amount: $this->normalizeAmount($transaction['amount'] ?? '0.00'),
            userId: null,
            franchiseeId: $this->intOrNull($transaction['franchisee_id'] ?? null),
            walletAccountId: $this->intOrNull($transaction['wallet_id'] ?? null),
            principalAmount: '0.00',
            giftAmount: '0.00',
            sourceModule: (string) ($transaction['source_module'] ?? 'settlement'),
            sourceType: (string) ($transaction['source_type'] ?? 'manual'),
            sourceId: (string) ($transaction['source_id'] ?? ''),
            truthTable: 'franchisee_wallet_transactions',
            isProjectionOnly: true,
            caliberKeys: $this->settlementCalibers($transaction),
            occurredAt: $this->parseOccurredAt($transaction['occurred_at'] ?? null),
            projectorVersion: self::VERSION,
            remark: (string) ($transaction['remark'] ?? ''),
        );
    }

    /**
     * @param list<WalletTransactionDto> $memberTransactions
     * @param list<array<string, mixed>> $settlementTransactions
     * @return list<AccountLedgerEntryDto>
     */
    public function rebuild(array $memberTransactions, array $settlementTransactions): array
    {
        $entries = [];

        foreach ($memberTransactions as $transaction) {
            $entry = $this->projectMemberTransaction($transaction);
            $entries[$entry->projectionKey] = $entry;
        }

        foreach ($settlementTransactions as $transaction) {
            $entry = $this->projectSettlementTransaction($transaction);
            $entries[$entry->projectionKey] = $entry;
        }

        return array_values($entries);
    }

    private function entryNo(string $prefix, string $projectionKey): string
    {
        return sprintf('LED-%s-%s', $prefix, strtoupper(substr(sha1($projectionKey), 0, 16)));
    }

    /**
     * @return list<string>
     */
    private function memberCalibers(string $businessType): array
    {
        return match ($businessType) {
            'recharge' => ['wallet_balance', 'financial_arrival'],
            'consume', 'merchant_debit' => ['wallet_balance', 'operating_flow'],
            'refund' => ['wallet_balance', 'financial_arrival'],
            'merchant_gift' => ['wallet_balance'],
            default => ['wallet_balance'],
        };
    }

    /**
     * @param array<string, mixed> $transaction
     * @return list<string>
     */
    private function settlementCalibers(array $transaction): array
    {
        $businessType = $this->settlementBusinessType($transaction);

        return match ($businessType) {
            'merchant_posting' => ['wallet_balance', 'operating_flow', 'financial_arrival'],
            'wallet_adjustment_credit', 'wallet_adjustment_debit' => ['wallet_balance', 'financial_arrival'],
            'withdraw_freeze', 'withdraw_release', 'withdraw_payout' => ['wallet_balance', 'financial_arrival'],
            'settlement_debit' => ['wallet_balance'],
            default => ['wallet_balance'],
        };
    }

    /**
     * @param array<string, mixed> $transaction
     */
    private function settlementBusinessType(array $transaction): string
    {
        $transactionType = (string) ($transaction['transaction_type'] ?? 'credit');
        $sourceType = (string) ($transaction['source_type'] ?? '');

        if ($sourceType === 'wallet_adjustment') {
            return $transactionType === 'debit'
                ? 'wallet_adjustment_debit'
                : 'wallet_adjustment_credit';
        }

        return match ($transactionType) {
            'credit' => 'merchant_posting',
            'debit' => 'settlement_debit',
            'freeze' => 'withdraw_freeze',
            'release' => 'withdraw_release',
            'payout' => 'withdraw_payout',
            default => 'settlement_unknown',
        };
    }

    private function settlementDirection(string $transactionType): string
    {
        return match ($transactionType) {
            'credit', 'release' => 'credit',
            default => 'debit',
        };
    }

    private function parseOccurredAt(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            return new DateTimeImmutable($value);
        }

        return new DateTimeImmutable();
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

    private function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }
}
