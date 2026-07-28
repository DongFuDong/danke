<?php

declare(strict_types=1);

namespace App\Modules\Points\Infrastructure\Repositories;

use App\Modules\Points\Domain\Contracts\PointsTransactionRepositoryInterface;
use App\Modules\Points\Domain\DTO\PointsTransactionDto;
use App\Modules\Points\Domain\Enums\PointsTransactionDirection;
use App\Modules\Points\Domain\Enums\PointsTransactionType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentPointsTransactionRepository implements PointsTransactionRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?PointsTransactionDto
    {
        $record = DB::table('points_transactions')
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(PointsTransactionDto $transaction): PointsTransactionDto
    {
        $id = (int) DB::table('points_transactions')->insertGetId([
            'transaction_no' => $transaction->transactionNo,
            'points_account_id' => $transaction->pointsAccountId,
            'user_id' => $transaction->userId,
            'scope_type' => $transaction->scopeType,
            'scope_id' => $transaction->scopeId,
            'direction' => $transaction->direction->value,
            'transaction_type' => $transaction->transactionType->value,
            'points' => $transaction->points,
            'before_points' => $transaction->beforePoints,
            'after_points' => $transaction->afterPoints,
            'frozen_points_delta' => $transaction->frozenPointsDelta,
            'source_module' => $transaction->sourceModule,
            'source_type' => $transaction->sourceType,
            'source_id' => $transaction->sourceId,
            'source_no' => $transaction->sourceNo,
            'idempotency_key' => $transaction->idempotencyKey,
            'expire_at' => $transaction->expireAt?->format('Y-m-d H:i:s'),
            'related_transaction_id' => $transaction->relatedTransactionId,
            'operator_type' => $transaction->operatorType,
            'operator_id' => $transaction->operatorId,
            'remark' => $transaction->remark,
            'occurred_at' => ($transaction->occurredAt ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'created_at' => now(),
        ]);

        return new PointsTransactionDto(
            id: $id,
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
    }

    private function mapRecord(object $record): PointsTransactionDto
    {
        return new PointsTransactionDto(
            id: (int) $record->id,
            transactionNo: (string) $record->transaction_no,
            pointsAccountId: (int) $record->points_account_id,
            userId: (int) $record->user_id,
            scopeType: (string) $record->scope_type,
            scopeId: (int) $record->scope_id,
            direction: PointsTransactionDirection::from((string) $record->direction),
            transactionType: PointsTransactionType::from((string) $record->transaction_type),
            points: (int) $record->points,
            beforePoints: (int) $record->before_points,
            afterPoints: (int) $record->after_points,
            frozenPointsDelta: (int) $record->frozen_points_delta,
            sourceModule: (string) $record->source_module,
            sourceType: (string) $record->source_type,
            sourceId: (string) $record->source_id,
            sourceNo: $record->source_no !== null ? (string) $record->source_no : null,
            idempotencyKey: (string) $record->idempotency_key,
            expireAt: $record->expire_at !== null ? new DateTimeImmutable((string) $record->expire_at) : null,
            relatedTransactionId: $record->related_transaction_id !== null ? (int) $record->related_transaction_id : null,
            operatorType: (string) $record->operator_type,
            operatorId: $record->operator_id !== null ? (int) $record->operator_id : null,
            remark: (string) $record->remark,
            occurredAt: new DateTimeImmutable((string) $record->occurred_at),
        );
    }
}
