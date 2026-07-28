<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Infrastructure\Repositories;

use App\Modules\Wallet\Domain\Contracts\WalletTransactionRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\WalletTransactionDto;
use App\Modules\Wallet\Domain\Enums\WalletTransactionDirection;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentWalletTransactionRepository implements WalletTransactionRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?WalletTransactionDto
    {
        $record = DB::table('wallet_transactions')
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(WalletTransactionDto $transaction): WalletTransactionDto
    {
        $id = (int) DB::table('wallet_transactions')->insertGetId([
            'transaction_no' => $transaction->transactionNo,
            'wallet_account_id' => $transaction->walletAccountId,
            'user_id' => $transaction->userId,
            'franchisee_id' => $transaction->franchiseeId,
            'store_id' => $transaction->storeId,
            'direction' => $transaction->direction->value,
            'transaction_type' => $transaction->transactionType->value,
            'principal_amount' => $transaction->principalAmount,
            'gift_amount' => $transaction->giftAmount,
            'total_amount' => $transaction->totalAmount,
            'before_principal_balance' => $transaction->beforePrincipalBalance,
            'before_gift_balance' => $transaction->beforeGiftBalance,
            'before_total_balance' => $transaction->beforeTotalBalance,
            'after_principal_balance' => $transaction->afterPrincipalBalance,
            'after_gift_balance' => $transaction->afterGiftBalance,
            'after_total_balance' => $transaction->afterTotalBalance,
            'source_module' => $transaction->sourceModule,
            'source_type' => $transaction->sourceType,
            'source_id' => $transaction->sourceId,
            'idempotency_key' => $transaction->idempotencyKey,
            'related_transaction_id' => $transaction->relatedTransactionId,
            'operator_type' => $transaction->operatorType,
            'operator_id' => $transaction->operatorId,
            'remark' => $transaction->remark,
            'occurred_at' => ($transaction->occurredAt ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'created_at' => now(),
        ]);

        return new WalletTransactionDto(
            id: $id,
            transactionNo: $transaction->transactionNo,
            walletAccountId: $transaction->walletAccountId,
            userId: $transaction->userId,
            franchiseeId: $transaction->franchiseeId,
            storeId: $transaction->storeId,
            direction: $transaction->direction,
            transactionType: $transaction->transactionType,
            principalAmount: $transaction->principalAmount,
            giftAmount: $transaction->giftAmount,
            totalAmount: $transaction->totalAmount,
            beforePrincipalBalance: $transaction->beforePrincipalBalance,
            beforeGiftBalance: $transaction->beforeGiftBalance,
            beforeTotalBalance: $transaction->beforeTotalBalance,
            afterPrincipalBalance: $transaction->afterPrincipalBalance,
            afterGiftBalance: $transaction->afterGiftBalance,
            afterTotalBalance: $transaction->afterTotalBalance,
            sourceModule: $transaction->sourceModule,
            sourceType: $transaction->sourceType,
            sourceId: $transaction->sourceId,
            idempotencyKey: $transaction->idempotencyKey,
            relatedTransactionId: $transaction->relatedTransactionId,
            operatorType: $transaction->operatorType,
            operatorId: $transaction->operatorId,
            remark: $transaction->remark,
            occurredAt: $transaction->occurredAt,
        );
    }

    private function mapRecord(object $record): WalletTransactionDto
    {
        return new WalletTransactionDto(
            id: (int) $record->id,
            transactionNo: (string) $record->transaction_no,
            walletAccountId: (int) $record->wallet_account_id,
            userId: (int) $record->user_id,
            franchiseeId: (int) $record->franchisee_id,
            storeId: $record->store_id !== null ? (int) $record->store_id : null,
            direction: WalletTransactionDirection::from((string) $record->direction),
            transactionType: WalletTransactionType::from((string) $record->transaction_type),
            principalAmount: (string) $record->principal_amount,
            giftAmount: (string) $record->gift_amount,
            totalAmount: (string) $record->total_amount,
            beforePrincipalBalance: (string) $record->before_principal_balance,
            beforeGiftBalance: (string) $record->before_gift_balance,
            beforeTotalBalance: (string) $record->before_total_balance,
            afterPrincipalBalance: (string) $record->after_principal_balance,
            afterGiftBalance: (string) $record->after_gift_balance,
            afterTotalBalance: (string) $record->after_total_balance,
            sourceModule: (string) $record->source_module,
            sourceType: (string) $record->source_type,
            sourceId: (string) $record->source_id,
            idempotencyKey: (string) $record->idempotency_key,
            relatedTransactionId: $record->related_transaction_id !== null ? (int) $record->related_transaction_id : null,
            operatorType: (string) $record->operator_type,
            operatorId: $record->operator_id !== null ? (int) $record->operator_id : null,
            remark: (string) $record->remark,
            occurredAt: new DateTimeImmutable((string) $record->occurred_at),
        );
    }
}
