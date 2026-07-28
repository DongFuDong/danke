<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\Contracts;

use App\Shared\Support\Idempotency\DTO\IdempotencyRecordDto;

interface IdempotencyRecordRepositoryInterface
{
    public function find(string $scope, string $idempotencyKey): ?IdempotencyRecordDto;

    public function createProcessing(IdempotencyRecordDto $record): IdempotencyRecordDto;

    public function refreshProcessing(
        string $scope,
        string $idempotencyKey,
        string $requestHash,
        \DateTimeImmutable $lockedUntil,
    ): bool;

    public function markSucceeded(
        string $scope,
        string $idempotencyKey,
        int $responseCode,
        mixed $responseBody,
        \DateTimeImmutable $finishedAt,
    ): void;

    public function markFailed(
        string $scope,
        string $idempotencyKey,
        int $responseCode,
        mixed $responseBody,
        \DateTimeImmutable $finishedAt,
    ): void;
}
