<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Idempotency;

use App\Models\IdempotencyRecord;
use App\Shared\Support\Idempotency\Contracts\IdempotencyRecordRepositoryInterface;
use App\Shared\Support\Idempotency\DTO\IdempotencyRecordDto;
use App\Shared\Support\Idempotency\Exceptions\DuplicateIdempotencyRecordException;
use App\Shared\Support\Idempotency\IdempotencyStatus;
use Illuminate\Database\QueryException;

class EloquentIdempotencyRecordRepository implements IdempotencyRecordRepositoryInterface
{
    public function find(string $scope, string $idempotencyKey): ?IdempotencyRecordDto
    {
        $record = IdempotencyRecord::query()
            ->where('scope', $scope)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->toDto($record);
    }

    public function createProcessing(IdempotencyRecordDto $record): IdempotencyRecordDto
    {
        try {
            $model = IdempotencyRecord::query()->create([
                'idempotency_key' => $record->idempotencyKey,
                'scope' => $record->scope,
                'actor_type' => $record->actorType,
                'actor_id' => $record->actorId,
                'business_type' => $record->businessType,
                'business_id' => $record->businessId,
                'request_hash' => $record->requestHash,
                'status' => $record->status,
                'response_code' => $record->responseCode,
                'response_body' => $record->responseBody,
                'locked_until' => $record->lockedUntil,
                'finished_at' => $record->finishedAt,
            ]);
        } catch (QueryException $queryException) {
            throw new DuplicateIdempotencyRecordException(
                previous: $queryException,
                message: 'Duplicate idempotency record detected.'
            );
        }

        return $this->toDto($model);
    }

    public function refreshProcessing(
        string $scope,
        string $idempotencyKey,
        string $requestHash,
        \DateTimeImmutable $lockedUntil,
    ): bool {
        $updatedRows = IdempotencyRecord::query()
            ->where('scope', $scope)
            ->where('idempotency_key', $idempotencyKey)
            ->where('request_hash', $requestHash)
            ->where(function ($query): void {
                $query->whereIn('status', [
                    IdempotencyStatus::FAILED,
                    IdempotencyStatus::EXPIRED,
                ])->orWhere(function ($processingQuery): void {
                    $processingQuery->where('status', IdempotencyStatus::PROCESSING)
                        ->where(function ($timeQuery): void {
                            $timeQuery->whereNull('locked_until')
                                ->orWhere('locked_until', '<=', new \DateTimeImmutable());
                        });
                });
            })
            ->update([
                'status' => IdempotencyStatus::PROCESSING,
                'response_code' => null,
                'response_body' => null,
                'locked_until' => $lockedUntil,
                'finished_at' => null,
                'updated_at' => new \DateTimeImmutable(),
            ]);

        return $updatedRows > 0;
    }

    public function markSucceeded(
        string $scope,
        string $idempotencyKey,
        int $responseCode,
        mixed $responseBody,
        \DateTimeImmutable $finishedAt,
    ): void {
        IdempotencyRecord::query()
            ->where('scope', $scope)
            ->where('idempotency_key', $idempotencyKey)
            ->update([
                'status' => IdempotencyStatus::SUCCEEDED,
                'response_code' => $responseCode,
                'response_body' => $responseBody,
                'locked_until' => null,
                'finished_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ]);
    }

    public function markFailed(
        string $scope,
        string $idempotencyKey,
        int $responseCode,
        mixed $responseBody,
        \DateTimeImmutable $finishedAt,
    ): void {
        IdempotencyRecord::query()
            ->where('scope', $scope)
            ->where('idempotency_key', $idempotencyKey)
            ->update([
                'status' => IdempotencyStatus::FAILED,
                'response_code' => $responseCode,
                'response_body' => $responseBody,
                'locked_until' => null,
                'finished_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ]);
    }

    private function toDto(IdempotencyRecord $record): IdempotencyRecordDto
    {
        return new IdempotencyRecordDto(
            idempotencyKey: (string) $record->getAttribute('idempotency_key'),
            scope: (string) $record->getAttribute('scope'),
            actorType: (string) $record->getAttribute('actor_type'),
            actorId: $record->getAttribute('actor_id'),
            businessType: $record->getAttribute('business_type'),
            businessId: $record->getAttribute('business_id'),
            requestHash: (string) $record->getAttribute('request_hash'),
            status: (string) $record->getAttribute('status'),
            responseCode: $record->getAttribute('response_code'),
            responseBody: $record->getAttribute('response_body'),
            lockedUntil: $record->getAttribute('locked_until')?->toDateTimeImmutable(),
            finishedAt: $record->getAttribute('finished_at')?->toDateTimeImmutable(),
        );
    }
}
