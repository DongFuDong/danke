<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Support\Idempotency;

use App\Shared\Support\Idempotency\Contracts\IdempotencyRecordRepositoryInterface;
use App\Shared\Support\Idempotency\DTO\IdempotencyRecordDto;
use App\Shared\Support\Idempotency\Exceptions\DuplicateIdempotencyRecordException;
use App\Shared\Support\Idempotency\IdempotencyStatus;

final class InMemoryIdempotencyRecordRepository implements IdempotencyRecordRepositoryInterface
{
    /**
     * @var array<string, IdempotencyRecordDto>
     */
    private array $records = [];

    public function find(string $scope, string $idempotencyKey): ?IdempotencyRecordDto
    {
        return $this->records[$this->index($scope, $idempotencyKey)] ?? null;
    }

    public function createProcessing(IdempotencyRecordDto $record): IdempotencyRecordDto
    {
        $index = $this->index($record->scope, $record->idempotencyKey);

        if (isset($this->records[$index])) {
            throw new DuplicateIdempotencyRecordException('Duplicate record.');
        }

        $this->records[$index] = $record;

        return $record;
    }

    public function refreshProcessing(
        string $scope,
        string $idempotencyKey,
        string $requestHash,
        \DateTimeImmutable $lockedUntil,
    ): bool {
        $index = $this->index($scope, $idempotencyKey);
        $record = $this->records[$index] ?? null;

        if ($record === null || $record->requestHash !== $requestHash) {
            return false;
        }

        if (! in_array($record->status, [
            IdempotencyStatus::FAILED,
            IdempotencyStatus::EXPIRED,
            IdempotencyStatus::PROCESSING,
        ], true)) {
            return false;
        }

        $this->records[$index] = new IdempotencyRecordDto(
            idempotencyKey: $record->idempotencyKey,
            scope: $record->scope,
            actorType: $record->actorType,
            actorId: $record->actorId,
            businessType: $record->businessType,
            businessId: $record->businessId,
            requestHash: $record->requestHash,
            status: IdempotencyStatus::PROCESSING,
            lockedUntil: $lockedUntil,
        );

        return true;
    }

    public function markSucceeded(
        string $scope,
        string $idempotencyKey,
        int $responseCode,
        mixed $responseBody,
        \DateTimeImmutable $finishedAt,
    ): void {
        $index = $this->index($scope, $idempotencyKey);
        $record = $this->records[$index];

        $this->records[$index] = new IdempotencyRecordDto(
            idempotencyKey: $record->idempotencyKey,
            scope: $record->scope,
            actorType: $record->actorType,
            actorId: $record->actorId,
            businessType: $record->businessType,
            businessId: $record->businessId,
            requestHash: $record->requestHash,
            status: IdempotencyStatus::SUCCEEDED,
            responseCode: $responseCode,
            responseBody: $responseBody,
            finishedAt: $finishedAt,
        );
    }

    public function markFailed(
        string $scope,
        string $idempotencyKey,
        int $responseCode,
        mixed $responseBody,
        \DateTimeImmutable $finishedAt,
    ): void {
        $index = $this->index($scope, $idempotencyKey);
        $record = $this->records[$index];

        $this->records[$index] = new IdempotencyRecordDto(
            idempotencyKey: $record->idempotencyKey,
            scope: $record->scope,
            actorType: $record->actorType,
            actorId: $record->actorId,
            businessType: $record->businessType,
            businessId: $record->businessId,
            requestHash: $record->requestHash,
            status: IdempotencyStatus::FAILED,
            responseCode: $responseCode,
            responseBody: $responseBody,
            finishedAt: $finishedAt,
        );
    }

    private function index(string $scope, string $idempotencyKey): string
    {
        return $scope.'|'.$idempotencyKey;
    }
}
