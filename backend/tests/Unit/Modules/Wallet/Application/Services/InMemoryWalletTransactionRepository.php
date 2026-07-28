<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\Contracts\WalletTransactionRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\WalletTransactionDto;

class InMemoryWalletTransactionRepository implements WalletTransactionRepositoryInterface
{
    /**
     * @var array<string, WalletTransactionDto>
     */
    private array $transactionsByIdempotencyKey = [];

    /**
     * @var list<WalletTransactionDto>
     */
    private array $transactions = [];

    private int $nextId = 1;

    public function findByIdempotencyKey(string $idempotencyKey): ?WalletTransactionDto
    {
        return $this->transactionsByIdempotencyKey[$idempotencyKey] ?? null;
    }

    public function create(WalletTransactionDto $transaction): WalletTransactionDto
    {
        $persisted = new WalletTransactionDto(
            id: $this->nextId++,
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

        $this->transactionsByIdempotencyKey[$persisted->idempotencyKey] = $persisted;
        $this->transactions[] = $persisted;

        return $persisted;
    }

    /**
     * @return list<WalletTransactionDto>
     */
    public function all(): array
    {
        return $this->transactions;
    }
}
