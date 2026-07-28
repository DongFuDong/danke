<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Points\Application\Services;

use App\Modules\Points\Domain\Contracts\PointsTransactionRepositoryInterface;
use App\Modules\Points\Domain\DTO\PointsTransactionDto;

class InMemoryPointsTransactionRepository implements PointsTransactionRepositoryInterface
{
    /**
     * @var array<string, PointsTransactionDto>
     */
    private array $transactionsByIdempotencyKey = [];

    /**
     * @var list<PointsTransactionDto>
     */
    private array $transactions = [];

    private int $nextId = 1;

    public function findByIdempotencyKey(string $idempotencyKey): ?PointsTransactionDto
    {
        return $this->transactionsByIdempotencyKey[$idempotencyKey] ?? null;
    }

    public function create(PointsTransactionDto $transaction): PointsTransactionDto
    {
        $persisted = new PointsTransactionDto(
            id: $this->nextId++,
            transactionNo: $transaction->transactionNo,
            pointsAccountId: $transaction->pointsAccountId,
            userId: $transaction->userId,
            scopeType: $transaction->scopeType,
            scopeId: $transaction->scopeId,
            direction: $transaction->direction,
            transactionType: $transaction->transactionType,
            points: $transaction->points,
            beforePoints: $transaction->beforePoints,
            afterPoints: $transaction->afterPoints,
            frozenPointsDelta: $transaction->frozenPointsDelta,
            sourceModule: $transaction->sourceModule,
            sourceType: $transaction->sourceType,
            sourceId: $transaction->sourceId,
            sourceNo: $transaction->sourceNo,
            idempotencyKey: $transaction->idempotencyKey,
            expireAt: $transaction->expireAt,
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
     * @return list<PointsTransactionDto>
     */
    public function all(): array
    {
        return $this->transactions;
    }
}
